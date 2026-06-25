<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up()
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('name'); // Guruh nomi (masalan: FR-01)
            
            // FOREIGN KEYS (Ko'priklar)
            // 1. Bu guruh qaysi kursga tegishli?
            $table->foreignId('course_id')->constrained('courses')->onDelete('cascade');
            // 2. Bu guruhga qaysi o'qituvchi dars beradi?
            // (Izoh: 'teachers' jadvali bor deb hisoblayapmiz, oldingi darsda shunday nomlagandik)
            $table->foreignId('teacher_id')->constrained('teachers')->onDelete('cascade');
            
            // Dars vaqtlari
            $table->string('days'); // Qaysi kunlar (masalan: Toq kunlari)
            $table->time('start_time'); // Dars boshlanish vaqti (masalan: 14:00)
            
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('groups');
    }
};
