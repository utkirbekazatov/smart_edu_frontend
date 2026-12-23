<?php

namespace App\Http\Controllers;

use App\Models\Membership;
use App\Models\User;
use App\Services\AuthLinks;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Markaz a'zolari. Har bir so'rov faqat foydalanuvchining o'z markazi bilan cheklanadi.
class MemberController extends Controller
{
    private function manager(Request $request, int $center): Membership
    {
        $m = $request->user()->memberships()->where('center_id', $center)->whereIn('role', ['owner', 'admin'])->first();
        abort_unless($m !== null, 403, "Ruxsat yo'q");

        return $m;
    }

    // Owner: admin, o'qituvchi, o'quvchi. Admin: faqat o'qituvchi va o'quvchi.
    private function manageable(Membership $me): array
    {
        return $me->role === 'owner' ? ['admin', 'teacher', 'student'] : ['teacher', 'student'];
    }

    public function index(Request $request, int $center)
    {
        $this->manager($request, $center);

        return Membership::with('user')->where('center_id', $center)->latest('id')->paginate(50)->through(fn ($m) => [
            'id' => $m->id, 'role' => $m->role, 'name' => $m->user->name,
            'email' => $m->user->email, 'activated' => (bool) $m->user->password,
        ]);
    }

    public function store(Request $request, AuthLinks $links, int $center)
    {
        $me = $this->manager($request, $center);
        $data = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255',
            'role' => ['required', Rule::in($this->manageable($me))],
        ]);

        [$user, $member] = DB::transaction(function () use ($data, $center) {
            $user = User::firstOrCreate(['email' => Str::lower($data['email'])], ['name' => $data['name']]);
            abort_if($user->memberships()->where('center_id', $center)->exists(), 422, "Bu email markazda allaqachon bor");

            return [$user, Membership::create(['center_id' => $center, 'user_id' => $user->id, 'role' => $data['role']])];
        });

        // Paroli bor foydalanuvchiga taklif kerak emas
        $sent = $user->password ? null : $links->send($user, 'invite');

        return response()->json(['id' => $member->id, 'mail_sent' => $sent], 201);
    }

    public function resend(Request $request, AuthLinks $links, int $center, int $id)
    {
        $me = $this->manager($request, $center);
        $member = Membership::where('center_id', $center)->whereIn('role', $this->manageable($me))->findOrFail($id);
        abort_if((bool) $member->user->password, 422, "Foydalanuvchi parolini o'rnatgan");

        return response()->json(['mail_sent' => $links->send($member->user, 'invite')]);
    }

    public function destroy(Request $request, int $center, int $id)
    {
        $me = $this->manager($request, $center);
        Membership::where('center_id', $center)->whereIn('role', $this->manageable($me))->findOrFail($id)->delete();

        return response()->json(['message' => "O'chirildi"]);
    }
}
