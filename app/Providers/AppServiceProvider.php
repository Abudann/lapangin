<?php

namespace App\Providers;

use App\Models\Pembayaran;
use App\Models\Refund;
use App\Support\SupabaseStorageAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

/**
 * Konfigurasi global yang dijalankan otomatis setiap kali aplikasi Laravel booting.
 */
class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Paksa skema HTTPS di production (Vercel) agar link asset & form tidak terkena mixed-content
        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

        // Daftarkan driver storage custom 'supabase' untuk menyimpan foto & bukti transfer saat online
        Storage::extend('supabase', function ($app, array $config) {
            $adapter = new SupabaseStorageAdapter(
                baseUrl: (string) ($config['url'] ?? ''),
                apiKey: (string) ($config['key'] ?? ''),
                bucket: (string) ($config['bucket'] ?? 'lapangin-media'),
            );

            return new FilesystemAdapter(
                new Filesystem($adapter, $config),
                $adapter,
                $config,
            );
        });

        // View Composer: otomatis kirim jumlah antrean pembayaran & refund menunggu ke badge sidebar admin
        View::composer('components.admin-sidebar', function ($view) {
            $pendingCount = 0;
            $pendingRefunds = 0;

            try {
                if (Schema::hasTable('pembayaran')) {
                    $pendingCount = Pembayaran::query()
                        ->where('status_verifikasi', 'menunggu')
                        ->count();
                }

                if (Schema::hasTable('refund')) {
                    $pendingRefunds = Refund::query()
                        ->where('status_refund', 'menunggu')
                        ->count();
                }
            } catch (\Throwable) {
                $pendingCount = 0;
                $pendingRefunds = 0;
            }

            $view->with('pendingPaymentsCount', $pendingCount);
            $view->with('pendingRefundsCount', $pendingRefunds);
        });
    }
}
