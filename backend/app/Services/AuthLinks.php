<?php

namespace App\Services;

use App\Models\AuthLink;
use App\Models\User;
use Illuminate\Support\Str;

class AuthLinks
{
    public function __construct(private Mailer $mailer) {}

    // type: invite (72 soat) | reset (30 daqiqa). Eski havola bekor bo'ladi.
    public function send(User $user, string $type): bool
    {
        $token = Str::random(48);
        AuthLink::updateOrCreate(
            ['user_id' => $user->id, 'type' => $type],
            ['token_hash' => hash('sha256', $token), 'expires_at' => $type === 'invite' ? now()->addHours(72) : now()->addMinutes(30)],
        );

        // Manzil faqat serverdagi sozlamadan olinadi (so'rovdagi Origin'ga ishonilmaydi)
        $url = rtrim((string) config('services.frontend_url'), '/')."/set-password/{$token}";
        $title = $type === 'invite' ? 'Sizni SmartEdu tizimiga taklif qilishdi' : 'Parolni tiklash';
        $html = '<h2>'.e($title).'</h2><p>Salom, '.e($user->name).'!</p><p><a href="'.e($url).'">Parolni o\'rnatish</a></p>';

        return $this->mailer->send($user->email, $user->name, $title, $html);
    }
}
