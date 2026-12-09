<?php

use App\Http\Controllers\Zwaj\AuthController;
use App\Http\Controllers\Zwaj\MarriageRequestController;
use App\Http\Controllers\Zwaj\NotificationController;
use App\Http\Controllers\Zwaj\OptionsController;
use App\Http\Controllers\Zwaj\PartnerController;
use App\Http\Controllers\Zwaj\ProfileController;
use Illuminate\Support\Facades\Route;

Route::get('/options', [OptionsController::class, 'index']);

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::post('/forgot-password', [AuthController::class, 'forgotPassword'])->middleware('throttle:5,1');
    Route::post('/reset-password', [AuthController::class, 'resetPassword'])->middleware('throttle:10,1');

    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/profile', [ProfileController::class, 'show']);
    Route::post('/profile', [ProfileController::class, 'store']);
    Route::match(['put', 'post'], '/profile/update', [ProfileController::class, 'update']);
    Route::put('/profile', [ProfileController::class, 'update']);

    Route::get('/partners', [PartnerController::class, 'index']);
    Route::get('/partners/{profile}', [PartnerController::class, 'show']);
    Route::post('/partners/{profile}/like', [PartnerController::class, 'like']);
    Route::post('/partners/{profile}/report', [PartnerController::class, 'report']);

    Route::get('/marriage-requests', [MarriageRequestController::class, 'index']);
    Route::post('/marriage-requests', [MarriageRequestController::class, 'store']);
    Route::post('/marriage-requests/{marriageRequest}/withdraw', [MarriageRequestController::class, 'withdraw']);
    Route::post('/marriage-requests/{marriageRequest}/cancel', [MarriageRequestController::class, 'cancel']);

    Route::get('/notifications', [NotificationController::class, 'index']);
    Route::post('/notifications/read-all', [NotificationController::class, 'readAll']);
    Route::post('/notifications/{userNotification}/read', [NotificationController::class, 'read']);
});
