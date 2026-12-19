<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Eski standart "admin" akkauntini o'chiradi, lekin faqat boshqa owner bor bo'lsa
        $other = DB::table('users')->where('is_owner', true)->where('username', '!=', 'admin')->exists();
        if (!$other) {
            return;
        }
        $admin = DB::table('users')->where('username', 'admin')->first();
        if ($admin) {
            DB::table('personal_access_tokens')
                ->where('tokenable_type', 'App\\Models\\User')
                ->where('tokenable_id', $admin->id)
                ->delete();
            DB::table('users')->where('id', $admin->id)->delete();
        }
    }

    public function down(): void
    {
        // Qaytarib bo'lmaydi
    }
};
