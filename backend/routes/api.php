<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\EducationController;
use App\Http\Controllers\PublicController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\InviteController;

Route::post('/login', [AuthController::class, 'login']);

// Bosh sahifa uchun ochiq ma'lumot (kurslar, o'qituvchi ismlari, umumiy sonlar)
Route::get('/public/overview', [PublicController::class, 'overview']);

// Kompaniya brendi (ochiq o'qish)
Route::get('/invite/{kind}/{token}', [InviteController::class, 'show']);
Route::post('/invite/{kind}/{token}', [InviteController::class, 'accept']);
Route::get('/company', [CompanyController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    // Foydalanuvchilar o'z parolini o'zgartiradi
    Route::post('/user/change-password', [AuthController::class, 'changePassword']);

    // Hamma kirgan foydalanuvchi ko'ra oladi
    Route::get('/courses', [EducationController::class, 'getCourses']);
    Route::get('/groups', [EducationController::class, 'getGroups']);

    // Joriy foydalanuvchi va ruxsatlari
    Route::get('/me', [AuthController::class, 'me']);

    // Ruxsatlar har bir controller ichida tekshiriladi
    Route::put('/admin/company', [CompanyController::class, 'update']);

    Route::post('/admin/create-user', [AdminController::class, 'createUser']);
    Route::get('/admin/users', [AdminController::class, 'getUsers']);
    Route::put('/admin/users/{role}/{id}', [AdminController::class, 'updateUser']);
    Route::delete('/admin/users/{role}/{id}', [AdminController::class, 'deleteUser']);
    Route::post('/admin/reset-password', [AdminController::class, 'resetPassword']);

    Route::post('/admin/courses', [EducationController::class, 'createCourse']);
    Route::put('/admin/courses/{id}', [EducationController::class, 'updateCourse']);
    Route::delete('/admin/courses/{id}', [EducationController::class, 'deleteCourse']);

    Route::post('/admin/groups', [EducationController::class, 'createGroup']);
    Route::put('/admin/groups/{id}/students', [EducationController::class, 'setGroupStudents']);
    Route::put('/admin/groups/{id}', [EducationController::class, 'updateGroup']);
    Route::delete('/admin/groups/{id}', [EducationController::class, 'deleteGroup']);

    // Faqat owner: rollar va xodimlar
    Route::post('/admin/invite/{kind}/{id}', [InviteController::class, 'resend']);

    Route::get('/admin/roles', [StaffController::class, 'roles']);
    Route::post('/admin/roles', [StaffController::class, 'createRole']);
    Route::put('/admin/roles/{id}', [StaffController::class, 'updateRole']);
    Route::delete('/admin/roles/{id}', [StaffController::class, 'deleteRole']);
    Route::get('/admin/staff', [StaffController::class, 'staff']);
    Route::post('/admin/staff', [StaffController::class, 'createStaff']);
    Route::put('/admin/staff/{id}', [StaffController::class, 'updateStaff']);
    Route::delete('/admin/staff/{id}', [StaffController::class, 'deleteStaff']);
});
