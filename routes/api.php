<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\CategoryController;
use App\Http\Controllers\Api\V1\ModifierController;
use App\Http\Controllers\Api\V1\ModifierGroupController;
use App\Http\Controllers\Api\V1\UserController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->group(function (): void {
        Route::post('login', [AuthController::class, 'login'])
            ->middleware('throttle:10,1')
            ->name('api.v1.auth.login');
        Route::middleware(['auth:sanctum', 'active'])->group(function (): void {

            Route::get('me', [AuthController::class, 'me'])
                ->name('api.v1.auth.me');

            Route::post('logout', [AuthController::class, 'logout'])
                ->name('api.v1.auth.logout');

            Route::post('verify-pin', [AuthController::class, 'verifyPin'])
                ->middleware('throttle:10,1')
                ->name('api.v1.auth.verify-pin');
        });
    });
    Route::middleware(['auth:sanctum', 'active', 'role:admin'])->group(function (): void {
        Route::apiResource('users', UserController::class)
            ->only(['index', 'store', 'show', 'update'])
            ->names('api.v1.users');
    });
    Route::middleware(['auth:sanctum', 'active'])->group(function (): void {
        Route::apiResource('categories', CategoryController::class)
            ->only(['index', 'show'])
            ->names('api.v1.categories');

        Route::apiResource('modifier-groups', ModifierGroupController::class)
            ->only(['index', 'show'])
            ->names('api.v1.modifier-groups');
    });

    Route::middleware(['auth:sanctum', 'active', 'role:admin,manager'])->group(function (): void {
        Route::apiResource('categories', CategoryController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('api.v1.categories');

        Route::apiResource('modifier-groups', ModifierGroupController::class)
            ->only(['store', 'update', 'destroy'])
            ->names('api.v1.modifier-groups');

        Route::apiResource('modifier-groups.modifiers', ModifierController::class)
            ->only(['store', 'update', 'destroy'])
            ->scoped()
            ->names('api.v1.modifier-groups.modifiers');
    });
});
