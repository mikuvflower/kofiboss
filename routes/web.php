<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InventoryController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\ProductController;
use App\Http\Controllers\ReceiptController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ShiftController;
use App\Http\Controllers\StaffController;
use App\Http\Controllers\VoidController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.submit');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/password', [AuthController::class, 'editPassword'])->name('password.edit');
    Route::put('/password', [AuthController::class, 'updatePassword'])->name('password.update');
    Route::get('/receipts', [ReceiptController::class, 'index'])->name('receipts.index');
    Route::get('/receipts/{order}', [ReceiptController::class, 'show'])->name('receipts.show');
    Route::get('/shifts', [ShiftController::class, 'index'])->name('shifts.index');
    Route::post('/shifts/open', [ShiftController::class, 'open'])->name('shifts.open');
    Route::post('/shifts/{shift}/period', [ShiftController::class, 'updatePeriod'])->name('shifts.period');
    Route::post('/shifts/{shift}/close', [ShiftController::class, 'close'])->name('shifts.close');
    Route::post('/shifts/{shift}/cash-movements', [ShiftController::class, 'cashMovement'])->name('shifts.cash-movements');
    Route::view('/support', 'support')->name('support');

    Route::middleware('role:staff|owner')->group(function () {
        Route::get('/pos', [PosController::class, 'index'])->name('pos');
        Route::post('/pos/checkout', [PosController::class, 'checkout'])->name('pos.checkout');
        Route::get('/transactions/{order}/receipt', [PosController::class, 'receipt'])->name('transactions.receipt');
        Route::get('/void-requests', [VoidController::class, 'staffIndex'])->name('voids.index');
        Route::post('/orders/{order}/void-request', [VoidController::class, 'store'])->name('voids.store');
    });

    Route::middleware('role:owner|manager')->prefix('owner')->name('owner.')->group(function () {
        Route::get('voids', [VoidController::class, 'ownerIndex'])->name('voids.index');
        Route::post('voids/{voidRequest}/approve', [VoidController::class, 'approve'])->name('voids.approve');
        Route::post('voids/{voidRequest}/reject', [VoidController::class, 'reject'])->name('voids.reject');
    });

    Route::middleware('role:owner')->prefix('owner')->name('owner.')->group(function () {
        Route::resource('products', ProductController::class);
        Route::resource('ingredients', InventoryController::class);
        Route::post('ingredients/{ingredient}/stock', [InventoryController::class, 'stock'])->name('ingredients.stock');
        Route::resource('staff', StaffController::class)->except(['show']);
        Route::get('reports', [ReportController::class, 'index'])->name('reports.index');
    });
});
