<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membatasi halaman: pengguna yang belum login dikembalikan ke halaman login.
 * Alias: checkislogin
 */
class CheckIsLogin
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! Auth::check()) {
            // guest() menyimpan URL tujuan sehingga setelah login pengguna kembali ke halaman itu (redirect()->intended)
            return redirect()->guest(route('login'))->withErrors('Silahkan login terlebih dahulu!');
        }

        return $next($request);
    }
}
