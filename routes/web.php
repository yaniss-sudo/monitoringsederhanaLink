<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\PackageAdminController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\VoucherStatusController;
use Illuminate\Support\Facades\Route;

// ---------- Publik (pelanggan) ----------
Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::get('/paket/{package}/pesan', [OrderController::class, 'create'])->name('order.create');
Route::post('/paket/{package}/pesan', [OrderController::class, 'store'])
    ->middleware('throttle:5,1')->name('order.store');

Route::get('/pesanan/{code}', [OrderController::class, 'show'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:30,1')->name('order.show');

// Endpoint polling status pembayaran otomatis (JSON)
Route::get('/pesanan/{code}/status', [OrderController::class, 'statusJson'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:60,1')->name('order.status.json');

// Endpoint konfirmasi pembayaran ke Payment Gateway internal (127.0.0.1:8090)
Route::post('/pesanan/{code}/bayar', [OrderController::class, 'payViaGateway'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:10,1')->name('order.pay');

Route::post('/pesanan/{code}/bukti', [OrderController::class, 'uploadProof'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:10,1')->name('order.proof');

Route::get('/cek', [VoucherStatusController::class, 'form'])->name('check.form');
Route::post('/cek', [VoucherStatusController::class, 'check'])
    ->middleware('throttle:10,1')->name('check.run');

// ---------- Admin ----------
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')->name('login.attempt');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::redirect('/', '/admin/pesanan');
        Route::get('/pesanan', [OrderAdminController::class, 'index'])->name('admin.orders');
        Route::post('/pesanan/{order}/konfirmasi', [OrderAdminController::class, 'confirm'])->name('admin.orders.confirm');
        Route::post('/pesanan/{order}/tolak', [OrderAdminController::class, 'reject'])->name('admin.orders.reject');
        Route::post('/pesanan/{order}/terbitkan-ulang', [OrderAdminController::class, 'retry'])->name('admin.orders.retry');

        Route::get('/paket', [PackageAdminController::class, 'index'])->name('admin.packages');
        Route::post('/paket', [PackageAdminController::class, 'store'])->name('admin.packages.store');
        Route::put('/paket/{package}', [PackageAdminController::class, 'update'])->name('admin.packages.update');
        Route::patch('/paket/{package}/toggle', [PackageAdminController::class, 'toggle'])->name('admin.packages.toggle');
        Route::delete('/paket/{package}', [PackageAdminController::class, 'destroy'])->name('admin.packages.destroy');
    });
});
