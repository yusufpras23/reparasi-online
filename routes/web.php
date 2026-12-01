<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CustomerPortalController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\KendaraanController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasterController;
use App\Http\Controllers\PerbaikanController;
use App\Http\Controllers\ProgresController;
use App\Http\Controllers\TargetController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

// ---------- Halaman customer (tanpa login) ----------
Route::get('/', [CustomerPortalController::class, 'form'])->name('customer.form');
Route::post('/cek', [CustomerPortalController::class, 'cari'])->name('customer.cari')->middleware('throttle:20,1');
Route::get('/progres/{kode}', [CustomerPortalController::class, 'progres'])->name('customer.progres');
Route::post('/progres/{kode}/setuju', [CustomerPortalController::class, 'setuju'])->name('customer.setuju');

// ---------- Login staf ----------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'form'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// ---------- Panel staf ----------
Route::middleware('auth')->prefix('staf')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Semua yang login boleh melihat SPK, update tahap, upload foto & catatan.
    Route::get('/spk', [PerbaikanController::class, 'index'])->name('spk.index');

    Route::middleware('role:admin,sa,kepala_bengkel')->group(function () {
        Route::get('/spk/baru', [PerbaikanController::class, 'create'])->name('spk.create');
        Route::post('/spk', [PerbaikanController::class, 'store'])->name('spk.store');
        Route::get('/spk/{perbaikan}/ubah', [PerbaikanController::class, 'edit'])->name('spk.edit');
        Route::put('/spk/{perbaikan}', [PerbaikanController::class, 'update'])->name('spk.update');
        Route::post('/spk/{perbaikan}/keluar', [PerbaikanController::class, 'keluar'])->name('spk.keluar');
        Route::get('/kendaraan/cari', [PerbaikanController::class, 'cariKendaraan'])->name('kendaraan.cari');
    });

    Route::get('/kendaraan', [KendaraanController::class, 'index'])->name('kendaraan.index');
    Route::get('/kendaraan/{kendaraan}', [KendaraanController::class, 'show'])->whereNumber('kendaraan')->name('kendaraan.show');

    Route::get('/spk/{perbaikan}', [PerbaikanController::class, 'show'])->name('spk.show');
    Route::get('/spk/{perbaikan}/tahap', [ProgresController::class, 'formTahap'])->name('progres.form');
    Route::post('/spk/{perbaikan}/tahap', [ProgresController::class, 'pindahTahap'])->name('progres.tahap');
    Route::post('/spk/{perbaikan}/catatan', [ProgresController::class, 'catatan'])->name('progres.catatan');
    Route::post('/spk/{perbaikan}/foto', [ProgresController::class, 'foto'])->name('progres.foto');
    Route::delete('/foto/{foto}', [ProgresController::class, 'hapusFoto'])->name('progres.foto.hapus');

    Route::middleware('role:admin,kepala_bengkel')->group(function () {
        Route::get('/spk/{perbaikan}/target', [TargetController::class, 'edit'])->name('target.edit');
        Route::put('/spk/{perbaikan}/target', [TargetController::class, 'update'])->name('target.update');
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
    });

    Route::middleware('role:admin')->group(function () {
        Route::resource('users', UserController::class)->except(['show', 'destroy']);
        Route::get('/master', [MasterController::class, 'index'])->name('master');
        Route::post('/master/alasan', [MasterController::class, 'simpanAlasan'])->name('master.alasan');
        Route::patch('/master/alasan/{alasan}', [MasterController::class, 'toggleAlasan'])->name('master.alasan.toggle');
        Route::post('/master/asuransi', [MasterController::class, 'simpanAsuransi'])->name('master.asuransi');
        Route::put('/master/tahap', [MasterController::class, 'simpanTahap'])->name('master.tahap');
    });
});
