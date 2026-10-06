<?php

use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\LaporanRabController;
use App\Http\Controllers\TransaksiController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/login', [AuthController::class, 'showLoginForm']);
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {

    // Dashboard
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    // Modul Master Data COA
    Route::resource('/coa', CoaController::class)->except(['create', 'show', 'edit']);

    // Modul Input & Rekap Anggaran (RAB)
    Route::get('/anggaran', [AnggaranController::class, 'index'])->name('anggaran.index');
    Route::post('/anggaran', [AnggaranController::class, 'store'])->name('anggaran.store');
    Route::post('/anggaran/deskripsi', [AnggaranController::class, 'storeDeskripsi'])->name('anggaran.storeDeskripsi');
    Route::put('/anggaran/deskripsi/urutan', [AnggaranController::class, 'updateUrutan'])->name('anggaran.deskripsi.urutan');
    Route::put('/anggaran/deskripsi/{id}', [AnggaranController::class, 'updateDeskripsi'])->name('anggaran.deskripsi.update');
    Route::delete('/anggaran/deskripsi/{id}', [AnggaranController::class, 'destroyDeskripsi'])->name('anggaran.deskripsi.destroy');

    // Modul Operasional Finance
    Route::get('/transaksi', [TransaksiController::class, 'index'])->name('transaksi.index');
    Route::post('/transaksi', [TransaksiController::class, 'store'])->name('transaksi.store');
    Route::post('/transaksi/bulk', [TransaksiController::class, 'storeBulk'])->name('transaksi.bulk');
    Route::post('/transaksi/import', [TransaksiController::class, 'import'])->name('transaksi.import');

    Route::get('/buku-kas', function () {
        return view('buku-kas.index');
    })->name('buku-kas.index');

    // Modul Laporan Keuangan
    Route::get('/laporan/laba-rugi', function () {
        return view('laporan.laba-rugi');
    })->name('laporan.laba-rugi');

    Route::get('/laporan/neraca', function () {
        return view('laporan.neraca');
    })->name('laporan.neraca');

    Route::get('/laporan/rab', [LaporanRabController::class, 'index'])->name('laporan.rab');
    Route::get('/laporan/rab/export', [LaporanRabController::class, 'export'])->name('laporan.rab.export');
    Route::get('/laporan/rab/detail', [LaporanRabController::class, 'detail'])->name('laporan.rab.detail');

    // Management System
    Route::get('/users', function () {
        return view('users.index');
    })->name('users.index');

    Route::get('/log-activity', function () {
        return view('activity-log.index');
    })->name('log-activity.index');
});
