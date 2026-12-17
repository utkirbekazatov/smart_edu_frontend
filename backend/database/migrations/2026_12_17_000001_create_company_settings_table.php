<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kompaniya (o'quv markazi) sozlamalari. Jadvalda faqat BITTA qator bo'ladi.
        Schema::create('company_settings', function (Blueprint $table) {
            $table->id();
            $table->string('name', 60)->default('SmartEdu');
            $table->string('tagline', 80)->nullable()->default('Learning Center');
            $table->string('brand_color', 7)->nullable();      // masalan #4f46e5
            $table->longText('logo')->nullable();               // kichraytirilgan rasm (data URL)
            $table->string('phone', 40)->nullable();
            $table->string('email', 120)->nullable();
            $table->string('address', 200)->nullable();
            $table->string('website', 160)->nullable();
            $table->string('hours', 80)->nullable();
            $table->string('telegram', 80)->nullable();
            $table->string('instagram', 80)->nullable();
            $table->string('default_theme', 20)->default('auto'); // yangi foydalanuvchilar uchun mavzu
            $table->boolean('allow_special')->default(true);      // o'yin-kulgi uslublariga ruxsat
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('company_settings');
    }
};
