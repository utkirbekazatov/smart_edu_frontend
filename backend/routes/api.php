<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\CompanyController;

Route::post('/login', [AuthController::class, 'login']);

// Bosh sahifa uchun ochiq ma'lumot (kurslar, o'qituvchi ismlari, umumiy sonlar)
Route::get('/public/overview', [PublicController::class, 'overview']);

// Kompaniya brendi (ochiq o'qish)
Route::get('/company', [CompanyController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    // Kompaniya sozlamalarini o'zgartirish (faqat admin — controller ichida tekshiriladi)
    Route::put('/admin/company', [CompanyController::class, 'update']);
    // Admin huquqlari
    Route::post('/admin/create-user', [AdminController::class, 'createUser']);
    Route::get('/admin/users', [AdminController::class, 'getUsers']);
    Route::delete('/admin/users/{role}/{id}', [AdminController::class, 'deleteUser']);
    Route::post('/admin/reset-password', [AdminController::class, 'resetPassword']); // Yangi

    // Foydalanuvchilarning o'z parolini o'zgartirishi uchun
    Route::post('/user/change-password', [AuthController::class, 'changePassword']); // Yangi
    // Ta'lim tizimi yo'llari
    Route::get('/courses', [EducationController::class, 'getCourses']);
    Route::post('/admin/courses', [EducationController::class, 'createCourse']);
    Route::get('/groups', [EducationController::class, 'getGroups']);
    Route::post('/admin/groups', [EducationController::class, 'createGroup']);
});
