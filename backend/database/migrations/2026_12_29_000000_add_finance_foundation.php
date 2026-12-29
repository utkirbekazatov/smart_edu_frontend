<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Moliya poydevori: o'chirish o'rniga arxiv, amallar tarixi, kassir roli
return new class extends Migration
{
    public function up(): void
    {
        foreach (['memberships', 'groups', 'courses'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->softDeletes());
        }
        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('user_name')->nullable(); // foydalanuvchi o'chsa ham ko'rinadi
            $t->string('action', 20);
            $t->string('subject_type', 20);
            $t->unsignedBigInteger('subject_id');
            $t->string('subject_name')->nullable();
            $t->json('details')->nullable();
            $t->timestamp('created_at');
            $t->index(['center_id', 'id']);
        });
        $now = now();
        foreach (DB::table('centers')->pluck('id') as $center) {
            if (! DB::table('roles')->where('center_id', $center)->where('name', 'Kassir')->exists()) {
                DB::table('roles')->insert(['center_id' => $center, 'name' => 'Kassir', 'created_at' => $now, 'updated_at' => $now,
                    'permissions' => json_encode(['students.view', 'courses.view', 'groups.view', 'finance.view', 'finance.collect'])]);
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        foreach (['memberships', 'groups', 'courses'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropSoftDeletes());
        }
    }
};
