<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Promo;
use App\Models\User;
use Database\Seeders\DemoBookingSeeder;
use Database\Seeders\FeatureEnhancementDemoSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BootstrapProductionData extends Command
{
    protected $signature = 'lapangin:bootstrap-prod';

    protected $description = 'Mengisi data master awal (dan akun/demo opsional) secara idempoten saat database produksi masih kosong.';

    public function handle(): int
    {
        $isPgsql = DB::connection()->getDriverName() === 'pgsql';
        $lockKey = 92240043;

        if ($isPgsql) {
            DB::statement('SELECT pg_advisory_lock(?)', [$lockKey]);
        }

        try {
            // Jalankan migrasi secara aman di dalam advisory lock agar container cold-start bersamaan tidak saling balapan
            $this->call('migrate', [
                '--force' => true,
                '--no-interaction' => true,
            ]);

            $masterIncomplete = KategoriOlahraga::query()->count() === 0
                || Lapangan::query()->count() === 0
                || MetodePembayaran::query()->count() === 0
                || Promo::query()->count() === 0;

            if ($masterIncomplete) {
                $this->info('Menjalankan MasterDataSeeder...');
                $this->call('db:seed', [
                    '--class' => MasterDataSeeder::class,
                    '--force' => true,
                ]);
            }

            if (User::query()->count() === 0 && filled(env('SEED_ADMIN_PASSWORD'))) {
                $this->info('Menjalankan UserSeeder...');
                $this->call('db:seed', [
                    '--class' => UserSeeder::class,
                    '--force' => true,
                ]);
            }

            $missingDemoProof = Pembayaran::query()
                ->where('bukti_transfer', 'like', 'bukti-transfer/demo-%')
                ->pluck('bukti_transfer')
                ->contains(fn (string $path) => ! Storage::disk('public')->exists($path));

            if (
                (Booking::query()->count() === 0 || $missingDemoProof)
                && Lapangan::query()->exists()
                && User::query()->where('role', 'admin')->exists()
                && User::query()->where('role', 'member')->exists()
            ) {
                $this->info('Menjalankan DemoBookingSeeder...');
                $this->call('db:seed', [
                    '--class' => DemoBookingSeeder::class,
                    '--force' => true,
                ]);
            }

            // Seeder satu kali (idempoten) untuk data demo Refund H-2, Reschedule H-2, & Ulasan/Rating
            if (
                ! Booking::query()->where('kode_booking', 'BK-DEMO-0006')->exists()
                && Lapangan::query()->exists()
                && User::query()->where('role', 'admin')->exists()
                && User::query()->where('role', 'member')->exists()
            ) {
                $this->info('Menjalankan FeatureEnhancementDemoSeeder...');
                $this->call('db:seed', [
                    '--class' => FeatureEnhancementDemoSeeder::class,
                    '--force' => true,
                ]);
            }
        } finally {
            if ($isPgsql) {
                DB::statement('SELECT pg_advisory_unlock(?)', [$lockKey]);
            }
        }

        return self::SUCCESS;
    }
}
