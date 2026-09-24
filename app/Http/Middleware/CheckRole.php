<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CheckRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        if (!Auth::check()) {
            return redirect('/login');
        }

        $user = Auth::user();

        // Cek apakah peran user ada di dalam daftar role yang diizinkan
        if (in_array($user->peran, $roles)) {
            return $next($request);
        }

        // Jika tidak punya akses, kembalikan error 403 atau redirect
        abort(403, 'Anda tidak memiliki hak akses ke halaman ini.');
    }
}