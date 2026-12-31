<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ThemeController;
use App\Http\Controllers\Api\V1\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login'])
        ->middleware('throttle:api-login');

    Route::middleware(['auth:sanctum', 'tenant.active', 'tenant.scope', 'role:student', 'throttle:api'])
        ->group(function () {
            Route::post('auth/logout', [AuthController::class, 'logout']);
            Route::post('auth/change-password', [AuthController::class, 'changePassword'])
                ->middleware('throttle:password-change');
            Route::get('me', [ProfileController::class, 'me']);
            Route::get('transactions', [TransactionController::class, 'index']);
            Route::get('theme', [ThemeController::class, 'show']);
        });
});
