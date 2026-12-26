<?php

namespace App\Http\Controllers;

use App\Models\AuthLink;
use App\Models\EmailCode;
use App\Models\TrustedDevice;
use App\Models\User;
use App\Services\AuthLinks;
use App\Services\Mailer;
use App\Services\MailTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    // 1-qadam: email + parol
    public function login(Request $request, Mailer $mailer)
    {
        $data = $request->validate(['email' => 'required|email', 'password' => 'required|string', 'device_token' => 'nullable|string', 'force' => 'boolean']);
        $user = User::where('email', Str::lower($data['email']))->first();

        if (! $user || ! $user->password || ! Hash::check($data['password'], $user->password)) {
            return response()->json(['message' => 'Email yoki parol xato'], 401);
        }

        // Xodim boshqa qurilmada kirgan bo'lsa, avval tasdiq so'raladi (kod hali yuborilmaydi)
        if (empty($data['force']) && self::primary($user)?->role !== 'student' && $user->tokens()->exists()) {
            return response()->json(['confirm_other_device' => true]);
        }

        if (! $user->requiresCodeAlways() && ! empty($data['device_token'])
            && TrustedDevice::where('user_id', $user->id)->where('token_hash', hash('sha256', $data['device_token']))->where('expires_at', '>', now())->exists()) {
            return $this->session($user);
        }

        $code = (string) random_int(100000, 999999);
        $id = (string) Str::uuid();
        EmailCode::where('user_id', $user->id)->delete();
        EmailCode::create(['id' => $id, 'user_id' => $user->id, 'code_hash' => hash_hmac('sha256', $code, config('app.key')), 'expires_at' => now()->addMinutes(5)]);

        if (! $mailer->send($user->email, $user->name, 'Kirish kodi', MailTemplate::code($user->name, $code))) {
            return response()->json(['message' => "Kod yuborilmadi. Birozdan keyin qayta urinib ko'ring."], 503);
        }

        return response()->json(['two_factor' => true, 'challenge' => $id, 'can_remember' => ! $user->requiresCodeAlways()]);
    }

    // 2-qadam: emaildagi kod
    public function verify(Request $request)
    {
        $data = $request->validate(['challenge' => 'required|uuid', 'code' => 'required|digits:6', 'remember' => 'boolean']);
        $row = EmailCode::find($data['challenge']);
        $invalid = response()->json(['message' => "Kod noto'g'ri yoki muddati tugagan"], 422);

        // Urinish soni atomik oshiriladi: parallel so'rovlar limitni aylanib o'tolmaydi
        if (! $row || $row->expires_at->isPast()
            || ! EmailCode::where('id', $row->id)->where('attempts', '<', 5)->increment('attempts')) {
            return $invalid;
        }
        if (! hash_equals($row->code_hash, hash_hmac('sha256', $data['code'], config('app.key')))) {
            return $invalid;
        }
        // Kod faqat bir marta ishlaydi
        if (! EmailCode::where('id', $row->id)->delete()) {
            return $invalid;
        }

        $user = $row->user;
        $device = null;
        if (($data['remember'] ?? false) && ! $user->requiresCodeAlways()) {
            $device = Str::random(48);
            TrustedDevice::create(['user_id' => $user->id, 'token_hash' => hash('sha256', $device), 'expires_at' => now()->addDays(30)]);
        }

        return $this->session($user, $device);
    }

    // Javob email bor-yo'qligini oshkor qilmaydi
    public function forgot(Request $request, AuthLinks $links)
    {
        $data = $request->validate(['email' => 'required|email']);
        if ($user = User::where('email', Str::lower($data['email']))->first()) {
            $links->send($user, $user->password ? 'reset' : 'invite');
        }

        return response()->json(['message' => "Agar bu email tizimda bo'lsa, unga havola yuborildi."]);
    }

    // Taklif yoki tiklash havolasi orqali parol o'rnatish
    public function setPassword(Request $request)
    {
        $data = $request->validate(['token' => 'required|string', 'password' => 'required|string|min:8|confirmed']);

        $user = DB::transaction(function () use ($data) {
            $link = AuthLink::where('token_hash', hash('sha256', $data['token']))->where('expires_at', '>', now())->lockForUpdate()->first();
            if (! $link) {
                return null;
            }
            $user = $link->user;
            $user->update(['password' => Hash::make($data['password'])]);
            $user->tokens()->delete();
            TrustedDevice::where('user_id', $user->id)->delete();
            EmailCode::where('user_id', $user->id)->delete();
            AuthLink::where('user_id', $user->id)->delete();

            return $user;
        });

        // Havola emailga borgan, ya'ni email egasi tasdiqlangan: kod so'ramasdan kiritamiz
        return $user
            ? $this->session($user)
            : response()->json(['message' => 'Havola yaroqsiz yoki muddati tugagan'], 422);
    }

    public function me(Request $request)
    {
        return response()->json($this->profile($request->user()));
    }

    public function logout(Request $request)
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Chiqildi']);
    }

    private function session(User $user, ?string $device = null)
    {
        // Xodimlar (o'quvchidan boshqa hamma) bir vaqtda bitta qurilmada: yangi kirish eskisini chiqaradi
        if (self::primary($user)?->role !== 'student') {
            $user->tokens()->delete();
        }

        return response()->json([
            'token' => $user->createToken('web')->plainTextToken,
            'device_token' => $device,
        ] + $this->profile($user));
    }

    private function profile(User $user): array
    {
        $memberships = $user->memberships()->with('center:id,name')->orderBy('id')->get();
        $main = self::primary($user);
        $kinds = ['owner' => 'owner', 'admin' => 'staff', 'teacher' => 'teacher', 'student' => 'student'];

        return [
            'user' => $user,
            'memberships' => $memberships,
            // Admin panel kutadigan maydonlar
            'kind' => $kinds[$main?->role] ?? null,
            'center_id' => $main?->center_id,
            'is_owner' => $main?->role === 'owner',
            'role_name' => $main?->role === 'admin' ? ($main->customRole?->name ?? 'Admin') : null,
            'permissions' => $main?->perms() ?? [],
        ];
    }
}
