<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CoaController;

Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/login', [AuthController::class, 'showLoginForm']);
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');


Route::middleware(['auth'])->group(function () {

    // ROLE: Admin, Staff Finance, Kepala Bagian
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');

    Route::get('/buku-kas', function () {
        return view('buku-kas.index');
    })->name('buku-kas.index');

    Route::get('/laporan/laba-rugi', function () {
        return view('laporan.laba-rugi');
    })->name('laporan.laba-rugi');

    Route::get('/laporan/neraca', function () {
        return view('laporan.neraca');
    })->name('laporan.neraca');

    Route::get('/laporan/rab', function () {
        return view('laporan.rab');
    })->name('laporan.rab');


    // Operasional: Staff Finance & Kepala Finance
    Route::middleware(['role:Staff Finance,Kepala Finance'])->group(function () {
        Route::get('/anggaran', function () {
            return view('anggaran.index');
        })->name('anggaran.index');

        Route::get('/transaksi', function () {
            return view('transaksi.index');
        })->name('transaksi.index');
    });


    // MASTER DATA & ADMIN SYSTEM (Admin Only)
    Route::middleware(['role:Admin'])->group(function () {
        // Cukup gunakan resource controller untuk COA (otomatis membuat route GET, POST, PUT, DELETE)
        Route::resource('/coa', CoaController::class)->except(['create', 'show', 'edit']);

        Route::get('/users', function () {
            return view('users.index');
        })->name('users.index');

        Route::get('/log-activity', function () {
            return view('activity-log.index');
        })->name('log-activity.index');
    });

});