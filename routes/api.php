<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\HealthController;
use App\Http\Controllers\Api\MediaController;
use Illuminate\Support\Facades\Route;

Route::get('/health', [HealthController::class, 'show']);

Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login'])
        ->middleware('pg.ratelimit:login');
    Route::get('/me', [AuthController::class, 'me'])
        ->middleware('jwt.admin:admin');
});

Route::get('/media/{id}', [MediaController::class, 'show']);

Route::prefix('admin')->middleware(['jwt.admin:admin', 'pg.ratelimit:admin-cms'])->group(function () {
    Route::post('/media', [MediaController::class, 'store']);
    Route::delete('/media/{id}', [MediaController::class, 'destroy']);
});
