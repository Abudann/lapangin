<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware pembatas hak akses berbasis peran (RBAC), didaftarkan sebagai alias 'role' di bootstrap/app.php.
 * Contoh pemakaian di routes/web.php: middleware(['auth', 'role:admin']) atau middleware(['auth', 'role:member']).
 */
class EnsureRole
{
    /**
     * Memeriksa apakah user yang sedang login memiliki salah satu role yang diizinkan rute.
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        // Jika belum login, arahkan ke halaman login
        if (! $user) {
            return redirect()->route('login');
        }

        // Jika role tidak cocok (misal member coba buka /admin), langsung tolak dengan HTTP 403 Forbidden
        if (! in_array($user->role, $roles, true)) {
            abort(403, 'Anda tidak memiliki akses ke halaman ini.');
        }

        // Lolos pemeriksaan: teruskan request ke Controller
        return $next($request);
    }
}
