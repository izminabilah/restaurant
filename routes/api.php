<?php

use App\Http\Controllers\FavoriteController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\RestaurantController;
use App\Http\Controllers\ApiLogController;

Route::prefix('auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login',    [AuthController::class, 'login']);
    Route::post('/2fa/verify', [TwoFactorController::class, 'verify']);
});

Route::middleware(['auth:api', 'api.logger'])->group(function () {
    Route::post('/auth/logout',  [AuthController::class, 'logout']);
    Route::get('/auth/me',       [AuthController::class, 'me']);
    Route::post('/auth/refresh', [AuthController::class, 'refresh']);

    Route::prefix('2fa')->group(function () {
        Route::get('/setup',   [TwoFactorController::class, 'setup']);
        Route::post('/enable', [TwoFactorController::class, 'enable']);
        Route::post('/disable',[TwoFactorController::class, 'disable']);
    });

    Route::prefix('restaurants')->group(function () {
        Route::get('/search',        [RestaurantController::class, 'search']);
        Route::get('/nearby',        [RestaurantController::class, 'nearby']);
        Route::get('/{id}',          [RestaurantController::class, 'show']);
        Route::get('/{id}/menu',     [RestaurantController::class, 'menu']);
        Route::get('/{id}/reviews',  [RestaurantController::class, 'reviews']);
    });

    Route::get('/cuisines',          [RestaurantController::class, 'cuisines']);

    Route::prefix('favorites')->group(function () {
        Route::get('/',                              [FavoriteController::class, 'index']);
        Route::post('/',                             [FavoriteController::class, 'store']);
        Route::get('/check/{restaurantId}',          [FavoriteController::class, 'check']);
        Route::get('/{id}',                          [FavoriteController::class, 'show']);
        Route::put('/{id}',                          [FavoriteController::class, 'update']);
        Route::delete('/{id}',                       [FavoriteController::class, 'destroy']);
        Route::delete('/restaurant/{restaurantId}',  [FavoriteController::class, 'destroyByRestaurantId']);
        Route::post('/{id}/sync',                    [FavoriteController::class, 'sync']);
    });

    Route::prefix('logs')->group(function () {
        Route::get('/',       [ApiLogController::class, 'index']);
        Route::get('/stats',  [ApiLogController::class, 'stats']);
        Route::get('/{log}',  [ApiLogController::class, 'show']);
    });
});
