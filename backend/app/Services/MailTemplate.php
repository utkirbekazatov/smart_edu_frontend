<?php

namespace App\Services;

// Barcha xatlar uchun bitta ko'rinish. Email dasturlari uchun: jadval + inline style.
class MailTemplate
{
    public static function code(string $name, string $code): string
    {
        $box = '<div style="margin:24px 0;padding:18px;background:#eef8fc;border:1px solid #bfe6f3;border-radius:12px;text-align:center;font-family:Consolas,Menlo,monospace;font-size:34px;font-weight:700;letter-spacing:10px;color:#050b14">'.e($code).'</div>';

        return self::layout('Kirish kodi', "Kod 5 daqiqa amal qiladi.", $name,
            'Tizimga kirish uchun quyidagi kodni kiriting:', $box,
            "Kod 5 daqiqa amal qiladi va faqat bir marta ishlaydi. Uni hech kimga bermang. Agar siz kirmoqchi bo'lmagan bo'lsangiz, parolingizni almashtiring.");
    }

    public static function link(string $name, string $type, string $url): string
    {
        [$title, $text, $button, $note] = $type === 'invite'
            ? ['Sizni SmartEdu tizimiga taklif qilishdi', "Siz uchun hisob ochildi. Kirish uchun o'zingizga parol o'rnating.", "Parol o'rnatish", 'Havola 72 soat amal qiladi.']
            : ['Parolni tiklash', "Yangi parol o'rnatish uchun tugmani bosing.", "Yangi parol o'rnatish", "Havola 30 daqiqa amal qiladi. Agar siz so'ramagan bo'lsangiz, bu xatga e'tibor bermang: parolingiz o'zgarmaydi."];

        $u = e($url);
        $action = '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:24px auto"><tr><td style="background:#0076b6;border-radius:10px"><a href="'.$u.'" style="display:inline-block;padding:14px 32px;color:#ffffff;font-size:15px;font-weight:700;text-decoration:none">'.e($button).'</a></td></tr></table>'
            .'<p style="margin:0 0 16px;font-size:12px;line-height:1.6;color:#64748b">Tugma ishlamasa, bu manzilni brauzerga ko\'chiring:<br><a href="'.$u.'" style="color:#0076b6;word-break:break-all">'.$u.'</a></p>';

        return self::layout($title, $text, $name, $text, $action, $note);
    }

    private static function layout(string $title, string $preview, string $name, string $text, string $body, string $note): string
    {
        return '<!doctype html><html lang="uz"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
            .'<body style="margin:0;padding:0;background:#f1f5f9;font-family:Segoe UI,Roboto,Arial,sans-serif">'
            .'<div style="display:none;max-height:0;overflow:hidden">'.e($preview).'</div>'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9"><tr><td align="center" style="padding:32px 12px">'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:480px;background:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e2e8f0">'
            .'<tr><td style="background:#050b14;border-bottom:3px solid #00b4d8;padding:20px 28px;font-size:20px;font-weight:700;color:#ffffff">Smart<span style="color:#00b4d8">Edu</span></td></tr>'
            .'<tr><td style="padding:28px">'
            .'<h1 style="margin:0 0 16px;font-size:20px;line-height:1.35;color:#0f172a">'.e($title).'</h1>'
            .'<p style="margin:0 0 6px;font-size:15px;color:#334155">Salom, '.e($name).'!</p>'
            .'<p style="margin:0;font-size:15px;line-height:1.6;color:#334155">'.e($text).'</p>'
            .$body
            .'<p style="margin:0;padding-top:16px;border-top:1px solid #e2e8f0;font-size:12px;line-height:1.6;color:#64748b">'.e($note).'</p>'
            .'</td></tr></table></td></tr></table></body></html>';
    }
}
