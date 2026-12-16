<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\CashierPartnerController;
use App\Http\Controllers\Admin\FinanceReportController;
use App\Http\Controllers\Admin\OrderAdminController;
use App\Http\Controllers\Admin\PackageAdminController;
use App\Http\Controllers\Admin\VoucherStockController;
use App\Http\Controllers\CashierRegisterController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\VoucherStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/tes-403', fn () => abort(403, 'Hanya kasir atau admin yang dapat mengakses halaman ini.'));
Route::get('/tes-429', fn () => abort(429));
Route::get('/tes-419', fn () => abort(419));
Route::get('/tes-500', fn () => abort(500));
// ---------- Publik (pelanggan) ----------
Route::get('/', [LandingController::class, 'index'])->name('landing');

Route::get('/paket/{package}/pesan', [OrderController::class, 'create'])->name('order.create');
Route::post('/paket/{package}/pesan', [OrderController::class, 'store'])
    ->middleware('throttle:5,1')->name('order.store');

Route::get('/pesanan/{code}', [OrderController::class, 'show'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:30,1')->name('order.show');

Route::get('/pesanan/{code}/status', [OrderController::class, 'statusJson'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:60,1')->name('order.status.json');

Route::post('/pesanan/{code}/bayar', [OrderController::class, 'payViaGateway'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:10,1')->name('order.pay');

Route::post('/pesanan/{code}/bukti', [OrderController::class, 'uploadProof'])
    ->where('code', '[A-Za-z0-9]{8,20}')
    ->middleware('throttle:10,1')->name('order.proof');

Route::get('/cek', [VoucherStatusController::class, 'form'])->name('check.form');
Route::post('/cek', [VoucherStatusController::class, 'check'])
    ->middleware('throttle:10,1')->name('check.run');

// ---------- Pendaftaran Mitra Kasir ----------
Route::middleware('guest')->group(function () {
    Route::get('/kasir/daftar', [CashierRegisterController::class, 'create'])->name('cashier.register');
    Route::post('/kasir/daftar', [CashierRegisterController::class, 'store'])
        ->middleware('throttle:5,1')->name('cashier.register.store');
});

// ---------- Panel Operasional (Admin Pengelola & Mitra Kasir) ----------
Route::prefix('admin')->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('/login', [AuthController::class, 'show'])->name('login');
        Route::post('/login', [AuthController::class, 'login'])
            ->middleware('throttle:5,1')->name('login.attempt');
    });

    Route::middleware('auth')->group(function () {
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
        Route::redirect('/', '/admin/pesanan');

        // Bersama (Admin Pengelola & Kasir aktif)
        Route::middleware('role:admin,cashier')->group(function () {
            Route::get('/pesanan', [OrderAdminController::class, 'index'])->name('admin.orders');
            Route::post('/pesanan/walk-in', [OrderAdminController::class, 'storeWalkIn'])->name('admin.orders.walkin');
            Route::post('/pesanan/{order}/konfirmasi', [OrderAdminController::class, 'confirm'])->name('admin.orders.confirm');
            Route::post('/pesanan/{order}/tolak', [OrderAdminController::class, 'reject'])->name('admin.orders.reject');
            Route::post('/pesanan/{order}/terbitkan-ulang', [OrderAdminController::class, 'retry'])->name('admin.orders.retry');

            // Request & Kuota Stok Voucher
            Route::get('/stok-voucher', [VoucherStockController::class, 'index'])->name('admin.stocks');
            Route::post('/stok-voucher', [VoucherStockController::class, 'store'])->name('admin.stocks.store');

            // Laporan Keuangan (Pemasukan & Pengeluaran)
            Route::get('/keuangan', [FinanceReportController::class, 'index'])->name('admin.finance');
        });

        // Khusus Admin Pengelola wids-shop
        Route::middleware('role:admin')->group(function () {
            Route::get('/paket', [PackageAdminController::class, 'index'])->name('admin.packages');
            Route::post('/paket', [PackageAdminController::class, 'store'])->name('admin.packages.store');
            Route::put('/paket/{package}', [PackageAdminController::class, 'update'])->name('admin.packages.update');
            Route::patch('/paket/{package}/toggle', [PackageAdminController::class, 'toggle'])->name('admin.packages.toggle');
            Route::delete('/paket/{package}', [PackageAdminController::class, 'destroy'])->name('admin.packages.destroy');

            // Verifikasi & Penetapan Node Mitra Kasir
            Route::get('/mitra-kasir', [CashierPartnerController::class, 'index'])->name('admin.cashiers');
            Route::post('/mitra-kasir/{cashier}/setujui', [CashierPartnerController::class, 'approve'])->name('admin.cashiers.approve');
            Route::post('/mitra-kasir/{cashier}/tolak', [CashierPartnerController::class, 'reject'])->name('admin.cashiers.reject');

            // Persetujuan Request Stok Voucher dari Kasir
            Route::post('/stok-voucher/{voucherRequest}/setujui', [VoucherStockController::class, 'approve'])->name('admin.stocks.approve');
            Route::post('/stok-voucher/{voucherRequest}/tolak', [VoucherStockController::class, 'reject'])->name('admin.stocks.reject');
        });
    });
});
