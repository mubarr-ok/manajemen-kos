<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ImportController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\SimulationController;
use App\Http\Controllers\RoomController;
use App\Http\Controllers\TenantController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/masuk', [AuthController::class, 'create'])->name('login');
Route::post('/masuk', [AuthController::class, 'store'])->middleware('throttle:10,1')->name('login.store');

Route::middleware('auth')->group(function () {
    Route::post('/keluar', [AuthController::class, 'destroy'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard');
    Route::get('/kamar', [RoomController::class, 'index'])->name('rooms.index');
    Route::get('/kamar/{room}', [RoomController::class, 'show'])->name('rooms.show');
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
    Route::get('/simulasi', [SimulationController::class, 'index'])->name('simulations.index');
    Route::get('/simulasi/hitung', fn () => redirect()->route('simulations.index'));
    Route::post('/simulasi/hitung', [SimulationController::class, 'calculate'])->name('simulations.calculate');
    Route::post('/simulasi/simpan', [SimulationController::class, 'save'])->name('simulations.save');
    Route::get('/simulasi/data', [SimulationController::class, 'status'])->name('simulations.status');
    Route::get('/simulasi/kompetitor/template', [SimulationController::class, 'competitorTemplate'])->name('simulations.competitors.template');
    Route::post('/simulasi/kompetitor', [SimulationController::class, 'importCompetitors'])->name('simulations.competitors.import');
    Route::post('/simulasi/profil-biaya', [SimulationController::class, 'saveCostProfile'])->name('simulations.cost-profile');
    Route::get('/simulasi/{scenario}/ekspor', [SimulationController::class, 'exportCsv'])->whereNumber('scenario')->name('simulations.export');
    Route::get('/simulasi/{scenario}/ekspor/{format}', [SimulationController::class, 'export'])->whereNumber('scenario')->whereIn('format',['csv','xlsx'])->name('simulations.export.format');
    Route::get('/impor/template', [ImportController::class, 'template'])->name('imports.template');
    Route::get('/impor', [ImportController::class, 'index'])->name('imports.index');
    Route::post('/impor', [ImportController::class, 'store'])->middleware('throttle:3,1')->name('imports.store');
    Route::get('/impor/{batch}', [ImportController::class, 'show'])->name('imports.show');
    Route::post('/impor/{batch}/batal', [ImportController::class, 'cancel'])->middleware('throttle:3,1')->name('imports.cancel');
    Route::post('/impor/{batch}/konfirmasi', [ImportController::class, 'confirm'])->middleware('throttle:3,1')->name('imports.confirm');
});
