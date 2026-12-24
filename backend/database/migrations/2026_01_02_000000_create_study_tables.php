<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete()->index();
            $t->string('name', 100);
            $t->string('address', 200)->nullable();
            $t->timestamps();
        });
        Schema::create('rooms', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->unsignedSmallInteger('capacity')->nullable();
            $t->timestamps();
            $t->index(['center_id', 'branch_id']);
        });
        Schema::create('courses', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->text('description')->nullable();
            $t->unsignedInteger('price'); // oylik, so'm
            $t->timestamps();
            $t->index('center_id');
        });
        Schema::create('groups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('center_id')->constrained()->cascadeOnDelete();
            $t->foreignId('course_id')->constrained(); // guruhi bor kurs o'chmaydi
            $t->foreignId('teacher_id')->nullable()->constrained('memberships')->nullOnDelete();
            $t->string('name', 100);
            $t->timestamps();
            $t->index('center_id');
            $t->index('course_id');
            $t->index('teacher_id');
        });
        Schema::create('enrollments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('student_id')->constrained('memberships')->cascadeOnDelete();
            $t->unsignedInteger('price')->nullable(); // null = kurs narxi
            $t->date('starts_on');
            $t->date('ends_on')->nullable();           // null = hozir o'qiyapti
            $t->timestamps();
            $t->index('group_id');
            $t->index('student_id');
        });
        // Bitta o'quvchi bitta guruhda faqat bir marta faol bo'ladi
        DB::statement('CREATE UNIQUE INDEX enrollments_active ON enrollments (group_id, student_id) WHERE ends_on IS NULL');

        Schema::create('schedule_slots', function (Blueprint $t) {
            $t->id();
            $t->foreignId('group_id')->constrained()->cascadeOnDelete();
            $t->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $t->unsignedTinyInteger('weekday'); // 1 = dushanba ... 7 = yakshanba
            $t->string('starts_at', 5);         // HH:MM
            $t->string('ends_at', 5);
            $t->index('group_id');
            $t->index(['weekday', 'room_id']);
        });
        Schema::create('contacts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('membership_id')->constrained()->cascadeOnDelete();
            $t->string('name', 100);
            $t->string('relation', 50)->nullable();
            $t->string('phone', 30);
            $t->index('membership_id');
        });
    }

    public function down(): void
    {
        foreach (['contacts', 'schedule_slots', 'enrollments', 'groups', 'courses', 'rooms', 'branches'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
