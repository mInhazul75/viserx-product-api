<?php

declare(strict_types=1);

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

Route::pattern('id', '[0-9]{1,18}');
Route::pattern('imageId', '[0-9]{1,18}');

Route::prefix('v1')->group(function (): void {
    Route::prefix('auth')->controller(AuthController::class)->group(function (): void {
        Route::middleware('throttle:auth')->group(function (): void {
            Route::post('register', 'register');
            Route::post('login', 'login');
        });

        Route::post('refresh', 'refresh');

        Route::middleware('auth:api')->group(function (): void {
            Route::post('logout', 'logout');
            Route::get('me', 'me');
        });
    });

    Route::middleware('auth:api')->group(function (): void {
        Route::prefix('products')->controller(ProductController::class)->group(function (): void {
            Route::get('/', 'index')->withoutMiddleware('auth:api');
            Route::post('/', 'store');
            Route::get('slug/{slug}', 'showBySlug')->withoutMiddleware('auth:api');
            Route::get('{id}', 'show');
            Route::put('{id}', 'update');
            Route::delete('{id}', 'destroy');
            Route::post('{id}/images', 'storeImages');
            Route::delete('{id}/images/{imageId}', 'destroyImage');
        });

        Route::prefix('categories')->controller(CategoryController::class)->group(function (): void {
            Route::get('/', 'index');
            Route::get('{id}', 'show');

            Route::middleware('can:manage-categories')->group(function (): void {
                Route::post('/', 'store');
                Route::put('{id}', 'update');
                Route::delete('{id}', 'destroy');
            });
        });
    });
});
