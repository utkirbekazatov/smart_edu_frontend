<?php

namespace App\Http\Controllers;

use App\Models\Role;

abstract class Controller
{
    // Ruxsat bo'lmasa 403 javob qaytaradi, bo'lsa null
    protected function deny($request, string $perm)
    {
        if (!Role::can($request->user(), $perm)) {
            return response()->json(['message' => "Sizda bu amal uchun ruxsat yo'q"], 403);
        }
        return null;
    }

    protected function denyOwner($request)
    {
        if (!Role::isOwner($request->user())) {
            return response()->json(['message' => "Bu amal faqat egasi (owner) uchun"], 403);
        }
        return null;
    }
}
