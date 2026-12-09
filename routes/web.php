<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/', DashboardController::class)->name('dashboard');
Route::get('/kamar', [RoomController::class, 'index'])->name('rooms.index');
Route::post('/kamar', [RoomController::class, 'store'])->name('rooms.store');
Route::put('/kamar/{room}', [RoomController::class, 'update'])->name('rooms.update');
Route::delete('/kamar/{room}', [RoomController::class, 'destroy'])->name('rooms.destroy');
Route::get('/penghuni', [TenantController::class, 'index'])->name('tenants.index');
Route::post('/penghuni', [TenantController::class, 'store'])->name('tenants.store');
Route::put('/penghuni/{tenant}', [TenantController::class, 'update'])->name('tenants.update');
Route::delete('/penghuni/{tenant}', [TenantController::class, 'destroy'])->name('tenants.destroy');
Route::get('/pembayaran', [PaymentController::class, 'index'])->name('payments.index');
Route::post('/pembayaran', [PaymentController::class, 'store'])->name('payments.store');
Route::delete('/pembayaran/{payment}', [PaymentController::class, 'destroy'])->name('payments.destroy');
