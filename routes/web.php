<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;

Route::get('/', function () {
    return view('welcome');
});

// Menampilkan Halaman Login (Default Root URL)
Route::get('/', [AuthController::class, 'showLoginForm'])->name('login');
Route::get('/login', [AuthController::class, 'showLoginForm']);

// Memproses Submit Form Login
Route::post('/login', [AuthController::class, 'login'])->name('login.post');

// Memproses Logout
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

Route::get('/dashboard', function () {
    return view('dashboard');
});

Route::get('/coa', function () {
    return view('coa.index');
});

Route::get('/anggaran', function () {
    return view('anggaran.index');
});

Route::get('/transaksi', function () {
    return view('transaksi.index');
});

Route::get('/buku-kas', function () {
    return view('buku-kas.index');
});

Route::get('/laporan/laba-rugi', function () {
    return view('laporan.laba-rugi');
});

Route::get('/laporan/neraca', function () {
    return view('laporan.neraca');
});

Route::get('/laporan/rab', function () {
    return view('laporan.rab');
});

Route::get('/users', function () {
    return view('users.index');
});

Route::get('/log-activity', function () {
    return view('activity-log.index');
});