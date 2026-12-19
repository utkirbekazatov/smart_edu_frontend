<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Har bir odamga alohida (rolnikidan farqli) ruxsatlar; null = rolniki
        Schema::table('users', function (Blueprint $table) {
            $table->json('permissions')->nullable();
        });
        Schema::table('teachers', function (Blueprint $table) {
            $table->json('permissions')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) { $table->dropColumn('permissions'); });
        Schema::table('teachers', function (Blueprint $table) { $table->dropColumn('permissions'); });
    }
};
