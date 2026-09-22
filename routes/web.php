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