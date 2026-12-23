<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('centers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 100);
            $t->timestamps();
        });

        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('password')->nullable(); // null = taklif hali qabul qilinmagan
            $t->timestamps();
        });

        Schema::create('memberships', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('role', 20); // owner | admin | teacher | student
            $t->timestamps();
            $t->unique(['center_id', 'user_id']);
            $t->index('user_id');
        });

        // Taklif va parol tiklash havolalari (faqat xesh saqlanadi)
        Schema::create('auth_links', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('type', 10); // invite | reset
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at')->index();
            $t->unique(['user_id', 'type']);
        });

        Schema::create('email_codes', function (Blueprint $t) {
            $t->uuid('id')->primary();
            $t->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $t->string('code_hash', 64);
            $t->unsignedSmallInteger('attempts')->default(0);
            $t->timestamp('expires_at')->index();
        });

        Schema::create('trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->timestamp('expires_at')->index();
        });
    }

    public function down(): void
    {
        foreach (['trusted_devices', 'email_codes', 'auth_links', 'memberships', 'users', 'centers'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
