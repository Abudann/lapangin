<?php

namespace App\Providers;

use App\Models\Pembayaran;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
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
