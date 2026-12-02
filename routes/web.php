<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BudgetController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SavingsGoalController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TransactionController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'login'])->name('login.attempt');

    Route::get('/register', [RegisterController::class, 'show'])->name('register');
    Route::post('/register', [RegisterController::class, 'register'])->name('register.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');

    // Dashboard
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/chart-data', [DashboardController::class, 'chartData'])->name('dashboard.chart-data');

    // Transaksi (CRUD + Pemasukan & Pengeluaran views)
    Route::get('/transactions/income', [TransactionController::class, 'income'])->name('transactions.income');
    Route::get('/transactions/expense', [TransactionController::class, 'expense'])->name('transactions.expense');
    Route::resource('transactions', TransactionController::class)->except(['create', 'edit']);

    // Rekening
    Route::resource('accounts', AccountController::class)->except(['create', 'edit']);

    // Kategori
    Route::resource('categories', CategoryController::class)->except(['create', 'edit', 'show']);

    // Anggaran (Budgeting)
    Route::resource('budgets', BudgetController::class)->except(['create', 'edit', 'show']);

    // Tabungan & Target Keuangan
    Route::post('/savings/{saving}/contributions', [SavingsGoalController::class, 'addContribution'])
        ->name('savings.contributions.store');
    Route::delete('/savings/{saving}/contributions/{contribution}', [SavingsGoalController::class, 'destroyContribution'])
        ->name('savings.contributions.destroy');
    Route::resource('savings', SavingsGoalController::class)->except(['create', 'edit']);

    // Laporan Keuangan
    Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
    Route::get('/reports/export/pdf', [ReportController::class, 'exportPdf'])->name('reports.export.pdf');
    Route::get('/reports/export/excel', [ReportController::class, 'exportExcel'])->name('reports.export.excel');

    // Pengaturan & Profil
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::put('/settings/profile', [SettingsController::class, 'updateProfile'])->name('settings.profile.update');
    Route::delete('/settings/avatar', [SettingsController::class, 'removeAvatar'])->name('settings.avatar.destroy');
    Route::put('/settings/password', [SettingsController::class, 'updatePassword'])->name('settings.password.update');
    Route::patch('/settings/preferences', [SettingsController::class, 'updatePreferences'])->name('settings.preferences.update');
});
