<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use App\Models\CompanySetting;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;

class InviteController extends Controller
{
    const KINDS = ['staff' => User::class, 'teacher' => Teacher::class, 'student' => Student::class];

    private static function env(string $key)
    {
        $v = getenv($key);
        return $v !== false && $v !== '' ? $v : env($key);
    }

    // Taklif havolasini yaratadi va (agar email bo'lsa) yuboradi
    public static function issue($model, string $kind, Request $request): array
    {
        $token = Str::random(48);
        $model->invite_token = hash('sha256', $token);
        $model->invite_expires_at = now()->addHours(72);
        $model->save();

        $origin = rtrim($request->header('Origin') ?: (self::env('FRONTEND_URL') ?: ''), '/');
        $url = $origin . '/invite/' . $kind . '/' . $token;

        $sent = false;
        $error = null;
        if (!empty($model->email)) {
            [$sent, $error] = self::sendMail($model, $url);
        } else {
            $error = 'Email kiritilmagan';
        }
        return ['invite_url' => $url, 'mail_sent' => $sent, 'email' => $model->email, 'mail_error' => $sent ? null : $error];
    }

    private static function sendMail($model, string $url): array
    {
        $brevo = self::env('BREVO_API_KEY');
        $key = self::env('RESEND_API_KEY');
        if (!$brevo && !$key) {
            return [false, "Server sozlanmagan: Render'da BREVO_API_KEY topilmadi"];
        }
        if ($brevo && !self::env('MAIL_FROM_ADDRESS')) {
            return [false, "Server sozlanmagan: Render'da MAIL_FROM_ADDRESS topilmadi"];
        }
        $company = CompanySetting::query()->first();
        $cname = $company && $company->name ? $company->name : 'SmartEdu';
        $from = self::env('MAIL_FROM_ADDRESS') ?: 'onboarding@resend.dev';
        $html = '<div style="font-family:Arial,sans-serif;max-width:480px">'
            . '<h2>' . e($cname) . '</h2>'
            . '<p>Salom, <b>' . e($model->name) . '</b>!</p>'
            . '<p>Sizni tizimga taklif qilishdi. Login: <b>' . e($model->username) . '</b></p>'
            . '<p><a href="' . e($url) . '" style="background:#0076B6;color:#fff;padding:12px 20px;border-radius:8px;text-decoration:none;display:inline-block">Parolni o\'rnatish</a></p>'
            . '<p style="color:#667">Havola 72 soat amal qiladi. Agar bu siz kutmagan xabar bo\'lsa, e\'tibor bermang.</p></div>';
        try {
            $subject = $cname . ': parolingizni o\'rnating';
            if ($brevo) {
                // Brevo: domen shart emas, faqat tasdiqlangan jo'natuvchi email
                $r = Http::withHeaders(['api-key' => $brevo])->timeout(15)->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => ['name' => $cname, 'email' => self::env('MAIL_FROM_ADDRESS')],
                    'to' => [['email' => $model->email, 'name' => $model->name]],
                    'subject' => $subject,
                    'htmlContent' => $html,
                ]);
                return $r->successful() ? [true, null] : [false, 'Brevo: ' . ($r->json('message') ?: ('HTTP ' . $r->status()))];
            }
            $r = Http::withToken($key)->timeout(15)->post('https://api.resend.com/emails', [
                'from' => $cname . ' <' . $from . '>',
                'to' => [$model->email],
                'subject' => $subject,
                'html' => $html,
            ]);
            return $r->successful() ? [true, null] : [false, 'Resend: ' . ($r->json('message') ?: ('HTTP ' . $r->status()))];
        } catch (\Throwable $e) {
            return [false, 'Ulanib bo\'lmadi: ' . $e->getMessage()];
        }
    }

    private function find(string $kind, string $token)
    {
        $class = self::KINDS[$kind] ?? null;
        if (!$class) {
            return null;
        }
        $m = $class::where('invite_token', hash('sha256', $token))->first();
        if (!$m || !$m->invite_expires_at || now()->gt($m->invite_expires_at)) {
            return null;
        }
        return $m;
    }

    // Taklifni qayta yuborish (admin)
    public function resend(Request $request, $kind, $id)
    {
        $perm = ['staff' => null, 'teacher' => 'teachers.edit', 'student' => 'students.edit'][$kind] ?? false;
        if ($perm === false) {
            return response()->json(['message' => 'Noto\'g\'ri tur'], 422);
        }
        if ($perm === null) {
            if ($d = $this->denyOwner($request)) return $d;
        } else {
            if ($d = $this->deny($request, $perm)) return $d;
        }
        $class = self::KINDS[$kind];
        $m = $class::findOrFail($id);
        if ($request->filled('email')) {
            $request->validate(['email' => 'email']);
            $m->email = $request->email;
        }
        if (empty($m->email)) {
            return response()->json(['message' => 'Avval email kiriting'], 422);
        }
        return response()->json(self::issue($m, $kind, $request), 200);
    }

    // Ochiq: taklif ma'lumotlari
    public function show($kind, $token)
    {
        $m = $this->find($kind, $token);
        if (!$m) {
            return response()->json(['message' => 'Havola yaroqsiz yoki muddati tugagan'], 404);
        }
        $c = CompanySetting::query()->first();
        return response()->json(['name' => $m->name, 'username' => $m->username, 'company' => $c ? $c->name : 'SmartEdu', 'logo' => $c ? $c->logo : null], 200);
    }

    // Ochiq: parol o'rnatish
    public function accept(Request $request, $kind, $token)
    {
        $m = $this->find($kind, $token);
        if (!$m) {
            return response()->json(['message' => 'Havola yaroqsiz yoki muddati tugagan'], 404);
        }
        $data = $request->validate(['password' => 'required|string|min:6|confirmed']);
        $m->password = Hash::make($data['password']);
        $m->invite_token = null;
        $m->invite_expires_at = null;
        $m->save();
        return response()->json(['message' => 'Parol o\'rnatildi'], 200);
    }
}
