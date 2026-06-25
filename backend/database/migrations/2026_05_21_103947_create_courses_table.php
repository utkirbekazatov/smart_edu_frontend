<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id(); // Primary Key (Avtomatik raqamlanadi)
            $table->string('name'); // Kurs nomi (masalan: Frontend)
            $table->text('description')->nullable(); // Kurs haqida qisqacha ma'lumot (nullable - bo'sh qolsa ham xato bermaydi)
            $table->integer('price'); // Kursning oylik narxi
            $table->timestamps(); // Qachon yaratilganini yozib boradi
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('courses');
    }
};
