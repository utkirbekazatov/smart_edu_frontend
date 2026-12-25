<?php

namespace App\Http\Controllers;

use App\Models\Center;
use Illuminate\Http\Request;

// Markaz brendi (nom, logo, rang, aloqa)
class CompanyController extends Controller
{
    private const DEFAULTS = [
        'tagline' => 'Learning Center', 'brand_color' => null, 'logo' => null, 'phone' => '', 'email' => '', 'address' => '',
        'website' => '', 'hours' => '', 'telegram' => '', 'instagram' => '', 'default_theme' => 'auto', 'allow_special' => true,
    ];

    private function present(?Center $c): array
    {
        return ['name' => $c?->name ?? 'SmartEdu'] + array_merge(self::DEFAULTS, $c?->settings ?? []);
    }

    // Ochiq: birinchi markaz brendi
    public function show()
    {
        return $this->present(Center::orderBy('id')->first());
    }

    public function update(Request $request)
    {
        $m = $request->user()->memberships()->where('role', 'owner')->orderBy('id')->first();
        abort_unless($m !== null, 403, 'Bu amal faqat egasi (owner) uchun');

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:60',
            'tagline' => 'sometimes|nullable|string|max:80',
            'brand_color' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => ['sometimes', 'nullable', 'string', 'max:400000', 'starts_with:data:image/'],
            'phone' => 'sometimes|nullable|string|max:40',
            'email' => 'sometimes|nullable|string|max:120',
            'address' => 'sometimes|nullable|string|max:200',
            'website' => 'sometimes|nullable|string|max:160',
            'hours' => 'sometimes|nullable|string|max:80',
            'telegram' => 'sometimes|nullable|string|max:80',
            'instagram' => 'sometimes|nullable|string|max:80',
            'default_theme' => 'sometimes|string|in:auto,dark,light,midnight,doska,custom,music,daftar,cyber',
            'allow_special' => 'sometimes|boolean',
        ]);
        $center = $m->center;
        $settings = array_merge($center->settings ?? [], array_diff_key($data, ['name' => 1]));
        $center->update(['name' => $data['name'] ?? $center->name, 'settings' => $settings]);

        return $this->present($center);
    }
}
