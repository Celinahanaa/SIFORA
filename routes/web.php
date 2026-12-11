<?php

use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\BarangController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\PosController;
use App\Http\Controllers\KadaluarsaController;
use App\Http\Controllers\LogAktivitasController;
use App\Http\Controllers\MasterDataController;

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login')->middleware('guest');
Route::post('/login', [AuthController::class, 'login'])->middleware('guest');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Protected Routes
Route::middleware('auth')->group(function () {

    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Barang
    Route::resource('barang', BarangController::class);

    // Transaksi
    Route::resource('transaksi', TransaksiController::class)->only(['index', 'create', 'store', 'show']);

    // Kadaluarsa: tarik produk kadaluarsa dari stok
    // (tarik-semua harus di atas {batch} supaya tidak dianggap id batch)
    Route::get('/kadaluarsa', [KadaluarsaController::class, 'index'])->name('kadaluarsa.index');
    Route::post('/kadaluarsa/tarik-semua', [KadaluarsaController::class, 'tarikSemua'])->name('kadaluarsa.tarik-semua');
    Route::post('/kadaluarsa/{batch}/tarik', [KadaluarsaController::class, 'tarik'])->name('kadaluarsa.tarik');

    // Master data kategori & satuan ({jenis} = kategori | satuan)
    Route::get('/master', [MasterDataController::class, 'index'])->name('master.index');
    Route::post('/master/{jenis}', [MasterDataController::class, 'store'])->name('master.store')->where('jenis', 'kategori|satuan');
    Route::put('/master/{jenis}/{id}', [MasterDataController::class, 'update'])->name('master.update')->where('jenis', 'kategori|satuan');
    Route::delete('/master/{jenis}/{id}', [MasterDataController::class, 'destroy'])->name('master.destroy')->where('jenis', 'kategori|satuan');

    // Log aktivitas perubahan data barang
    Route::get('/log-aktivitas', [LogAktivitasController::class, 'index'])->name('log.index');

    // POS (kasir)
    Route::get('/pos', [PosController::class, 'index'])->name('pos.index');
    Route::get('/pos/cari', [PosController::class, 'cari'])->name('pos.cari');
    Route::post('/pos', [PosController::class, 'store'])->name('pos.store');
    Route::get('/pos/nota/{penjualan}', [PosController::class, 'nota'])->name('pos.nota');

    // Laporan
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index');

    // Users (Admin only)
    Route::resource('users', UserController::class)->except(['show']);

    // exportexcel
    Route::get('/laporan/export', [LaporanController::class, 'export'])->name('laporan.export');
});
