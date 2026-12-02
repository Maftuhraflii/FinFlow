<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CategoryController;
use App\Http\Controllers\Api\DashboardController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\TransactionController;
use Illuminate\Support\Facades\Route;

Route::prefix('auth')->name('api.auth.')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->name('register');
    Route::post('/login', [AuthController::class, 'login'])->name('login');

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::get('/user', [AuthController::class, 'user'])->name('user');
    });
});

Route::middleware('auth:sanctum')->group(function () {
    Route::apiResource('transactions', TransactionController::class)->names('api.transactions');
    Route::apiResource('accounts', AccountController::class)->names('api.accounts');
    Route::apiResource('categories', CategoryController::class)->names('api.categories');

    Route::get('dashboard', [DashboardController::class, 'index'])->name('api.dashboard');

    Route::prefix('reports')->name('api.reports.')->group(function () {
        Route::get('summary', [ReportController::class, 'summary'])->name('summary');
        Route::get('transactions', [ReportController::class, 'transactions'])->name('transactions');
    });
});
