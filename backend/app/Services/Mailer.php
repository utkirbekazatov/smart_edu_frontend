<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

// Brevo HTTP API (Render bepul rejada SMTP portlari yopiq)
class Mailer
{
    public function send(string $email, string $name, string $subject, string $html): bool
    {
        try {
            $r = Http::withHeaders(['api-key' => (string) config('services.brevo_key')])
                ->timeout(15)
                ->post('https://api.brevo.com/v3/smtp/email', [
                    'sender' => ['name' => 'SmartEdu', 'email' => config('services.mail_from')],
                    'to' => [['email' => $email, 'name' => $name]],
                    'subject' => $subject,
                    'htmlContent' => $html,
                ]);
            if (! $r->successful()) {
                Log::warning('Email yuborilmadi', ['status' => $r->status(), 'body' => $r->body()]);
            }

            return $r->successful();
        } catch (\Throwable $e) {
            Log::warning('Email yuborilmadi: '.$e->getMessage());

            return false;
        }
    }
}
