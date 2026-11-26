<?php

namespace App\Providers;

use App\Models\Pembayaran;
use App\Support\SupabaseStorageAdapter;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use League\Flysystem\Filesystem;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        if ($this->app->environment('production') || request()->header('X-Forwarded-Proto') === 'https') {
            URL::forceScheme('https');
        }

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

        View::composer('components.admin-sidebar', function ($view) {
            $pendingCount = 0;

            try {
                if (Schema::hasTable('pembayaran')) {
                    $pendingCount = Pembayaran::query()
                        ->where('status_verifikasi', 'menunggu')
                        ->count();
                }
            } catch (\Throwable) {
                $pendingCount = 0;
            }

            $view->with('pendingPaymentsCount', $pendingCount);
        });
    }
}
