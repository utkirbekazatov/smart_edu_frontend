<?php

namespace App\Http\Controllers;

use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Http\Request;

class CompanyController extends Controller
{
    private const FIELDS = [
        'name', 'tagline', 'brand_color', 'logo', 'phone', 'email', 'address',
        'website', 'hours', 'telegram', 'instagram', 'default_theme', 'allow_special',
    ];

    // OCHIQ: login sahifasi, bosh sahifa, barcha panellar brend ma'lumotini shu yerdan oladi
    public function show()
    {
        $row = CompanySetting::first();
        $data = CompanySetting::defaults();
        if ($row) {
            foreach (self::FIELDS as $f) {
                $data[$f] = $row->{$f} ?? $data[$f];
            }
        }
        return response()->json($data, 200);
    }

    // FAQAT ADMIN: o'zgartirish
    public function update(Request $request)
    {
        // Admin "users" jadvalidagi foydalanuvchi; o'qituvchi/o'quvchi tokeni bilan o'zgartirib bo'lmaydi
        if (!\App\Models\Role::isOwner($request->user())) {
            return response()->json(['message' => 'Bu amal faqat egasi (owner) uchun'], 403);
        }

        $data = $request->validate([
            'name' => 'sometimes|required|string|max:60',
            'tagline' => 'sometimes|nullable|string|max:80',
            'brand_color' => ['sometimes', 'nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'logo' => 'sometimes|nullable|string|max:400000', // ~300 KB gacha rasm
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

        // Logo faqat rasm bo'lishi kerak (data:image/...)
        if (!empty($data['logo']) && !str_starts_with($data['logo'], 'data:image/')) {
            return response()->json(['message' => 'Logo rasm formatida bo\'lishi kerak'], 422);
        }

        $row = CompanySetting::first() ?? new CompanySetting(CompanySetting::defaults());
        $row->fill($data)->save();

        return $this->show();
    }
}
