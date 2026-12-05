<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\CustomerController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\FollowUpController;
use App\Http\Controllers\LeasingController;
use App\Http\Controllers\LeasingSubmissionController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\VehicleController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthenticatedSessionController::class, 'create'])->name('login');
    Route::post('/login', [AuthenticatedSessionController::class, 'store']);

    Route::get('/forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetLinkController::class, 'store'])->name('password.email');
    Route::get('/reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
    Route::post('/reset-password', [NewPasswordController::class, 'store'])->name('password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::prefix('orders')->name('orders.')->group(function () {
        Route::get('/', [OrderController::class, 'index'])->name('index');
        Route::get('/create', [OrderController::class, 'create'])->name('create');
        Route::post('/', [OrderController::class, 'store'])->name('store');
        Route::get('/{order}', [OrderController::class, 'show'])->name('show');
        Route::get('/{order}/edit', [OrderController::class, 'edit'])->name('edit');
        Route::put('/{order}', [OrderController::class, 'update'])->name('update');
        Route::post('/{order}/documents', [DocumentController::class, 'store'])->name('documents.store');
        Route::post('/{order}/leasing-submissions', [LeasingSubmissionController::class, 'store'])->name('leasing-submissions.store');
        Route::post('/{order}/follow-ups', [FollowUpController::class, 'store'])->name('follow-ups.store');

        Route::middleware('role:admin,supervisor')->group(function () {
            Route::patch('/{order}/chosen-submission', [OrderController::class, 'chooseSubmission'])->name('choose-submission');
        });

        Route::middleware('role:admin')->group(function () {
            Route::post('/{order}/cancel', [OrderController::class, 'cancel'])->name('cancel');
            Route::delete('/{order}', [OrderController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('documents')->name('documents.')->group(function () {
        Route::get('/{document}/file', [DocumentController::class, 'file'])->name('file');

        Route::middleware('role:admin,supervisor')->group(function () {
            Route::patch('/{document}/status', [DocumentController::class, 'updateStatus'])->name('update-status');
        });

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{document}', [DocumentController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('leasing-submissions')->name('leasing-submissions.')->group(function () {
        // Keputusan leasing (approve/reject dst.): admin dan supervisor saja.
        Route::patch('/{leasingSubmission}/status', [LeasingSubmissionController::class, 'updateStatus'])
            ->middleware('role:admin,supervisor')->name('update-status');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{leasingSubmission}', [LeasingSubmissionController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('follow-ups')->name('follow-ups.')->group(function () {
        Route::patch('/{followUp}/toggle', [FollowUpController::class, 'toggle'])->name('toggle');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{followUp}', [FollowUpController::class, 'destroy'])->name('destroy');
        });
    });

    Route::prefix('customers')->name('customers.')->group(function () {
        Route::get('/', [CustomerController::class, 'index'])->name('index');
        Route::get('/create', [CustomerController::class, 'create'])->name('create');
        Route::post('/', [CustomerController::class, 'store'])->name('store');
        Route::get('/{customer}/edit', [CustomerController::class, 'edit'])->name('edit');
        Route::put('/{customer}', [CustomerController::class, 'update'])->name('update');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{customer}', [CustomerController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/restore', [CustomerController::class, 'restore'])->name('restore')->whereNumber('id');
        });
    });

    Route::prefix('vehicles')->name('vehicles.')->group(function () {
        Route::get('/', [VehicleController::class, 'index'])->name('index');
        Route::get('/create', [VehicleController::class, 'create'])->name('create');
        Route::post('/', [VehicleController::class, 'store'])->name('store');
        Route::get('/{vehicle}/edit', [VehicleController::class, 'edit'])->name('edit');
        Route::put('/{vehicle}', [VehicleController::class, 'update'])->name('update');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{vehicle}', [VehicleController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/restore', [VehicleController::class, 'restore'])->name('restore')->whereNumber('id');
        });
    });

    Route::prefix('leasings')->name('leasings.')->group(function () {
        Route::get('/', [LeasingController::class, 'index'])->name('index');
        Route::get('/create', [LeasingController::class, 'create'])->name('create');
        Route::post('/', [LeasingController::class, 'store'])->name('store');
        Route::get('/{leasing}/edit', [LeasingController::class, 'edit'])->name('edit');
        Route::put('/{leasing}', [LeasingController::class, 'update'])->name('update');

        Route::middleware('role:admin')->group(function () {
            Route::delete('/{leasing}', [LeasingController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/restore', [LeasingController::class, 'restore'])->name('restore')->whereNumber('id');
        });
    });

    Route::prefix('reports')->name('reports.')->middleware('role:admin,supervisor')->group(function () {
        Route::get('/orders', [ReportController::class, 'index'])->name('orders');
        Route::get('/orders/export', [ReportController::class, 'exportExcel'])->name('orders.export');
        Route::get('/orders/pdf', [ReportController::class, 'pdf'])->name('orders.pdf');
    });

    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('audit-logs.index')->middleware('role:admin');

    Route::middleware('role:admin')->group(function () {
        Route::prefix('users')->name('users.')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('index');
            Route::get('/create', [UserController::class, 'create'])->name('create');
            Route::post('/', [UserController::class, 'store'])->name('store');
            Route::get('/{user}/edit', [UserController::class, 'edit'])->name('edit');
            Route::put('/{user}', [UserController::class, 'update'])->name('update');
            Route::delete('/{user}', [UserController::class, 'destroy'])->name('destroy');
            Route::patch('/{id}/restore', [UserController::class, 'restore'])->name('restore')->whereNumber('id');
        });

        Route::get('/settings', [SettingController::class, 'edit'])->name('settings.edit');
        Route::put('/settings', [SettingController::class, 'update'])->name('settings.update');
    });

    // Contoh pembatasan role — tinggal dipakai lagi di route-route modul berikutnya:
    // Route::middleware('role:admin')->group(fn () => ...);           // khusus Admin
    // Route::middleware('role:admin,supervisor')->group(fn () => ...); // Admin + Supervisor
    // Route::middleware('role:sales')->group(fn () => ...);            // khusus Sales
});

Route::redirect('/', '/dashboard');
