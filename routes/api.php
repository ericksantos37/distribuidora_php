<?php

use App\Http\Controllers\Api\Admin;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\ProductController;
use Illuminate\Support\Facades\Route;

// Catálogo público (somente leitura)
Route::get('/categories', [CategoryController::class, 'index']);
Route::get('/products', [ProductController::class, 'index']);
Route::get('/products/best-sellers', [ProductController::class, 'bestSellers']);
Route::get('/products/suggestions', [ProductController::class, 'suggestions']); // antes de {slug}
Route::get('/products/{slug}', [ProductController::class, 'show']);

// Conta
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:register');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/me', [AuthController::class, 'me']);
    Route::patch('/me', [AuthController::class, 'updateMe']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Pedidos do cliente
    Route::get('/orders', [OrderController::class, 'index']);
    Route::post('/orders', [OrderController::class, 'store'])->middleware('throttle:10,1');
    Route::get('/orders/{order}', [OrderController::class, 'show']);
    Route::post('/orders/{order}/cancel', [OrderController::class, 'cancel']);
    Route::get('/orders/{order}/receipt', [OrderController::class, 'receipt']);

    Route::prefix('admin')->name('admin.')->group(function () {
        // Employee e Admin: consultar, cadastrar e editar
        Route::middleware('role:employee,admin')->group(function () {
            Route::apiResource('categories', Admin\CategoryController::class)->except('destroy');
            Route::apiResource('products', Admin\ProductController::class)->except('destroy');
            Route::post('products/{product}/image', [Admin\ProductImageController::class, 'store']);
            Route::delete('products/{product}/image', [Admin\ProductImageController::class, 'destroy']);
            Route::get('orders', [Admin\OrderController::class, 'index']);
            Route::patch('orders/{order}/status', [Admin\OrderController::class, 'updateStatus']);
        });

        // Só Admin: excluir e gerenciar usuários
        Route::middleware('role:admin')->group(function () {
            Route::apiResource('categories', Admin\CategoryController::class)->only('destroy');
            Route::apiResource('products', Admin\ProductController::class)->only('destroy');
            Route::get('users', [Admin\UserController::class, 'index']);
            Route::patch('users/{user}/role', [Admin\UserController::class, 'updateRole']);
        });
    });
});
