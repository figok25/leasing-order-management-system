<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
        });
    });

    // Contoh pembatasan role — tinggal dipakai lagi di route-route modul berikutnya:
    // Route::middleware('role:admin')->group(fn () => ...);           // khusus Admin
    // Route::middleware('role:admin,supervisor')->group(fn () => ...); // Admin + Supervisor
    // Route::middleware('role:sales')->group(fn () => ...);            // khusus Sales
});

Route::redirect('/', '/dashboard');
