<?php

use App\Http\Controllers\ActivityLogController;
use App\Http\Controllers\AnggaranController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BukuKasController;
use App\Http\Controllers\BusinessLineMappingController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LabaRugiController;
use App\Http\Controllers\LaporanRabController;
use App\Http\Controllers\NeracaController;
use App\Http\Controllers\TransaksiController;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/login', [AuthController::class, 'showLoginForm']);
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::middleware(['auth'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/period-lock', [DashboardController::class, 'togglePeriodLock'])
        ->middleware('can:manage-period-lock')
        ->name('dashboard.period-lock');

    Route::get('/coa', [CoaController::class, 'index'])->name('coa.index');
    Route::middleware('can:manage-coa')->group(function () {
        Route::post('/coa', [CoaController::class, 'store'])->middleware('period.lock')->name('coa.store');
        Route::post('/coa/import', [CoaController::class, 'import'])->middleware('period.lock')->name('coa.import');
        Route::put('/coa/{coa}', [CoaController::class, 'update'])->middleware(['can:edit-coa', 'period.lock'])->name('coa.update');
        Route::post('/coa/opening-balances', [CoaController::class, 'updateBulkBalances'])
            ->middleware('can:edit-coa')
            ->name('coa.opening-balances');
    });
    Route::delete('/coa/{coa}', [CoaController::class, 'destroy'])
        ->middleware(['can:edit-coa', 'period.lock'])
        ->name('coa.destroy');

    Route::get('/anggaran', [AnggaranController::class, 'index'])
        ->middleware('can:access-input-pages')
        ->name('anggaran.index');
    Route::middleware('can:create-anggaran')->group(function () {
        Route::post('/anggaran', [AnggaranController::class, 'store'])->middleware('period.lock')->name('anggaran.store');
        Route::post('/anggaran/deskripsi', [AnggaranController::class, 'storeDeskripsi'])->middleware('period.lock')->name('anggaran.storeDeskripsi');
        Route::get('/anggaran/template', [AnggaranController::class, 'downloadTemplate'])->name('anggaran.template');
        Route::post('/anggaran/import', [AnggaranController::class, 'import'])->middleware('period.lock')->name('anggaran.import');
    });
    Route::middleware('can:manage-anggaran')->group(function () {
        Route::get('/pengaturan/lini-usaha', [BusinessLineMappingController::class, 'index'])
            ->name('business-lines.index');
        Route::post('/pengaturan/lini-usaha', [BusinessLineMappingController::class, 'store'])
            ->name('business-lines.store');
        Route::put('/pengaturan/lini-usaha/{id}', [BusinessLineMappingController::class, 'update'])
            ->name('business-lines.update');
        Route::delete('/pengaturan/lini-usaha/{id}', [BusinessLineMappingController::class, 'destroy'])
            ->name('business-lines.destroy');

        Route::put('/anggaran/deskripsi/urutan', [AnggaranController::class, 'updateUrutan'])->middleware('period.lock')->name('anggaran.deskripsi.urutan');
        Route::put('/anggaran/deskripsi/{id}', [AnggaranController::class, 'updateDeskripsi'])->middleware('period.lock')->name('anggaran.deskripsi.update');
    });
    Route::delete('/anggaran/deskripsi/{id}', [AnggaranController::class, 'destroyDeskripsi'])
        ->middleware(['can:delete-anggaran', 'period.lock'])
        ->name('anggaran.deskripsi.destroy');

    Route::get('/transaksi', [TransaksiController::class, 'index'])
        ->middleware('can:access-input-pages')
        ->name('transaksi.index');
    Route::get('/check-period-lock', [TransaksiController::class, 'checkPeriodLock'])
        ->middleware('can:manage-transaksi')
        ->name('transaksi.check-period-lock');
    Route::middleware('can:manage-transaksi')->group(function () {
        Route::post('/transaksi', [TransaksiController::class, 'store'])->middleware('period.lock')->name('transaksi.store');
        Route::post('/transaksi/bulk', [TransaksiController::class, 'storeBulk'])->middleware('period.lock')->name('transaksi.bulk');
        Route::post('/transaksi/import', [TransaksiController::class, 'import'])->middleware('period.lock')->name('transaksi.import');
    });

    Route::get('/buku-kas', [BukuKasController::class, 'index'])->name('buku-kas.index');
    Route::get('/buku-kas/cetak', [BukuKasController::class, 'print'])->name('buku-kas.print');
    Route::get('/buku-kas/ekspor', [BukuKasController::class, 'export'])->name('buku-kas.export');
    Route::middleware('can:manage-bank-transactions')->group(function () {
        Route::get('/buku-kas/transaksi/{transaction}/edit', [BukuKasController::class, 'editTransaction'])->name('buku-kas.transactions.edit');
        Route::put('/buku-kas/transaksi/{transaction}', [BukuKasController::class, 'updateTransaction'])->middleware('period.lock')->name('buku-kas.transactions.update');
        Route::delete('/buku-kas/transaksi/{transaction}', [BukuKasController::class, 'destroyTransaction'])->middleware('period.lock')->name('buku-kas.transactions.destroy');
    });

    // Modul Laporan Keuangan
    Route::get('/laporan/laba-rugi', [LabaRugiController::class, 'index'])->name('laporan.laba-rugi');
    Route::get('/laporan/laba-rugi/export/excel', [LabaRugiController::class, 'exportExcel'])->name('laporan.laba-rugi.export');

    Route::get('/laporan/neraca', [NeracaController::class, 'index'])->name('laporan.neraca');
    Route::get('/laporan/neraca/export/excel', [NeracaController::class, 'exportExcel'])->name('laporan.neraca.export');

    Route::get('/laporan/rab', [LaporanRabController::class, 'index'])->name('laporan.rab');
    Route::get('/laporan/rab/export', [LaporanRabController::class, 'export'])->name('laporan.rab.export');
    Route::get('/laporan/rab/detail', [LaporanRabController::class, 'detail'])->name('laporan.rab.detail');

    Route::middleware('can:manage-users')->group(function () {
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
        Route::post('/users', [UserController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserController::class, 'update'])->name('users.update');
        Route::delete('/users/{user}', [UserController::class, 'destroy'])->name('users.destroy');
    });

    Route::get('/log-activity', [ActivityLogController::class, 'index'])->name('activity-log.index');
});
