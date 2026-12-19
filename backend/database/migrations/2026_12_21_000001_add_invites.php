<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['users', 'teachers', 'students'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->string('email')->nullable();
                $table->string('invite_token')->nullable();
                $table->timestamp('invite_expires_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['users', 'teachers', 'students'] as $t) {
            Schema::table($t, function (Blueprint $table) {
                $table->dropColumn(['email', 'invite_token', 'invite_expires_at']);
            });
        }
    }
};
