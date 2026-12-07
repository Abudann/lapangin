<?php

use App\Http\Middleware\EnsureRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

// Titik konfigurasi inti Laravel 11: mendaftarkan file rute dan alias middleware custom.
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up', // endpoint cek kesehatan server (dipakai monitoring / deployment)
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Percayai reverse proxy (seperti Vercel) agar deteksi HTTPS & IP client akurat
        $middleware->trustProxies(at: '*');

        // Daftarkan alias 'role' supaya di routes/web.php cukup menulis role:admin / role:member
        $middleware->alias([
            'role' => EnsureRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })->create();
