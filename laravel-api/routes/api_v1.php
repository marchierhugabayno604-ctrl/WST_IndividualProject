<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\AuthorsController;
use App\Http\Controllers\Api\V1\ProductController;
use App\Http\Controllers\Api\V1\UserController;
use App\Http\Controllers\Api\V1\UserProductsController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware(['auth:api', 'jwt.version'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/me', [AuthController::class, 'me'])->name('me');
        Route::post('/refresh', [AuthController::class, 'refresh'])->name('refresh');
    });
});

Route::middleware(['auth:api', 'jwt.version'])->group(function () {
    Route::get('/products', [ProductController::class, 'index'])->name('products.index');
    Route::post('/products', [ProductController::class, 'store'])->name('products.store');
    Route::get('/products/{product}', [ProductController::class, 'show'])->name('products.show');

    // Authors are read only: list and show
    Route::apiResource('authors', AuthorsController::class)->only(['index', 'show']);
    Route::put('/products/{product}', [ProductController::class, 'replace'])->name('products.replace');
    Route::patch('/products/{product}', [ProductController::class, 'update'])->name('products.update');
    Route::delete('/products/{product}', [ProductController::class, 'destroy'])->name('products.destroy');

    Route::get('/users', [UserController::class, 'index'])->name('users.index');
    Route::post('/users', [UserController::class, 'store'])->name('users.store');
    Route::get('/users/{user}', [UserController::class, 'show'])->name('users.show');
    Route::put('/users/{user}', [UserController::class, 'replace'])->name('users.replace');
    Route::patch('/users/{user}', [UserController::class, 'update'])->name('users.update');
    Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');

    Route::get('/users/{user}/products', [UserProductsController::class, 'index'])->name('users.products.index')->scopeBindings();
    Route::post('/users/{user}/products', [UserProductsController::class, 'store'])->name('users.products.store')->scopeBindings();
    Route::put('/users/{user}/products/{product}', [UserProductsController::class, 'replace'])->name('users.products.replace')->scopeBindings();
    Route::patch('/users/{user}/products/{product}', [UserProductsController::class, 'update'])->name('users.products.update')->scopeBindings();
    Route::delete('/users/{user}/products/{product}', [UserProductsController::class, 'destroy'])->name('users.products.destroy')->scopeBindings();
});
