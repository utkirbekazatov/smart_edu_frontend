<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CompanySetting extends Model
{
    protected $fillable = [
        'name', 'tagline', 'brand_color', 'logo', 'phone', 'email', 'address',
        'website', 'hours', 'telegram', 'instagram', 'default_theme', 'allow_special',
    ];

    protected $casts = ['allow_special' => 'boolean'];

    // Standart qiymatlar (jadval hali bo'sh bo'lsa shular qaytariladi)
    public static function defaults(): array
    {
        return [
            'name' => 'SmartEdu', 'tagline' => 'Learning Center', 'brand_color' => null, 'logo' => null,
            'phone' => '', 'email' => '', 'address' => '', 'website' => '', 'hours' => '',
            'telegram' => '', 'instagram' => '', 'default_theme' => 'auto', 'allow_special' => true,
        ];
    }
}
