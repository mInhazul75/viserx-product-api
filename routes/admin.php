<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\EnsureUserIsAdmin;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/admin/dashboard');

Route::middleware('guest:web')->controller(AuthController::class)->group(function (): void {
    Route::get('login', 'create')->name('login');
    Route::post('login', 'store')->middleware('throttle:auth')->name('login.store');
});

Route::middleware(['auth:web', EnsureUserIsAdmin::class])->group(function (): void {
    Route::post('logout', [AuthController::class, 'destroy'])->name('logout');
    Route::get('dashboard', [DashboardController::class, 'index'])->name('dashboard');

    $resources = [
        'products' => ProductController::class,
        'categories' => CategoryController::class,
        'users' => UserController::class,
    ];

    foreach ($resources as $uri => $controller) {
        Route::prefix($uri)
            ->name("{$uri}.")
            ->controller($controller)
            ->where(['id' => '[0-9]{1,18}'])
            ->group(function (): void {
                Route::get('/', 'index')->name('index');
                Route::get('create', 'create')->name('create');
                Route::post('/', 'store')->name('store');
                Route::get('{id}/edit', 'edit')->name('edit');
                Route::put('{id}', 'update')->name('update');
                Route::delete('{id}', 'destroy')->name('destroy');
            });
    }
});
