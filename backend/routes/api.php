<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\MemberController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\PublicController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['ok' => true]));

Route::get('/public/overview', [PublicController::class, 'overview']);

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

    Route::get('/my/groups', [GroupController::class, 'mine']);

    Route::prefix('/centers/{center}')->whereNumber(['center', 'id', 'member', 'enrollment', 'slot'])->group(function () {
        Route::get('/options', [GroupController::class, 'options']);

        Route::get('/groups', [GroupController::class, 'index']);
        Route::post('/groups', [GroupController::class, 'store']);
        Route::get('/groups/{id}', [GroupController::class, 'show']);
        Route::put('/groups/{id}', [GroupController::class, 'update']);
        Route::delete('/groups/{id}', [GroupController::class, 'destroy']);
        Route::post('/groups/{id}/students', [GroupController::class, 'enroll']);
        Route::delete('/groups/{id}/students/{enrollment}', [GroupController::class, 'unenroll']);
        Route::post('/groups/{id}/slots', [GroupController::class, 'addSlot']);
        Route::delete('/groups/{id}/slots/{slot}', [GroupController::class, 'removeSlot']);

        Route::get('/students/{member}/contacts', [ContactController::class, 'index']);
        Route::post('/students/{member}/contacts', [ContactController::class, 'store']);
        Route::delete('/students/{member}/contacts/{id}', [ContactController::class, 'destroy']);

        Route::controller(CatalogController::class)->prefix('/{type}')->where(['type' => 'branches|rooms|courses'])->group(function () {
            Route::get('/', 'index');
            Route::post('/', 'store');
            Route::put('/{id}', 'update');
            Route::delete('/{id}', 'destroy');
        });
    });
});
