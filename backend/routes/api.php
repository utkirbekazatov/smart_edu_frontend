<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['ok' => true]));

// Kurslar 2-bosqichda qaytadi; bosh sahifa ungacha bo'sh ro'yxat oladi
Route::get('/public/overview', fn () => response()->json(['stats' => null, 'courses' => [], 'teachers' => []]));

Route::middleware('throttle:10,1')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/login/verify', [AuthController::class, 'verify']);
    Route::post('/password/set', [AuthController::class, 'setPassword']);
});
Route::post('/password/forgot', [AuthController::class, 'forgot'])->middleware('throttle:3,10');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::prefix('/centers/{center}/members')->whereNumber('center')->group(function () {
        Route::get('/', [MemberController::class, 'index']);
        Route::post('/', [MemberController::class, 'store']);
        Route::post('/{id}/invite', [MemberController::class, 'resend'])->middleware('throttle:5,1');
        Route::delete('/{id}', [MemberController::class, 'destroy']);
    });
});
