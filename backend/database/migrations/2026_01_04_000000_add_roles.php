<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->json('permissions');
            $t->timestamps();
            $t->index('center_id');
        });
        Schema::table('memberships', function (Blueprint $t) {
            $t->foreignId('role_id')->nullable()->constrained()->nullOnDelete();
            $t->json('permissions')->nullable(); // shaxsiy ruxsatlar (roldan ustun)
        });
        // Avval qo'shilgan adminlar huquqini saqlab qoladi
        DB::table('memberships')->where('role', 'admin')->update(['permissions' => json_encode([
            'students.view', 'students.edit', 'teachers.view', 'teachers.edit', 'courses.view', 'courses.edit', 'groups.view', 'groups.edit',
        ])]);
    }

    public function down(): void
    {
        Schema::table('memberships', function (Blueprint $t) {
            $t->dropConstrainedForeignId('role_id');
            $t->dropColumn('permissions');
        });
        Schema::dropIfExists('roles');
    }
};
