<?php

namespace App\Console\Commands;

use App\Models\Booking;
use App\Models\KategoriOlahraga;
use App\Models\User;
use Database\Seeders\DemoBookingSeeder;
use Database\Seeders\MasterDataSeeder;
use Database\Seeders\UserSeeder;
use Illuminate\Console\Command;

class BootstrapProductionData extends Command
{
    protected $signature = 'lapangin:bootstrap-prod';

    protected $description = 'Mengisi data master awal (dan akun/demo opsional) secara idempoten saat database produksi masih kosong.';

    public function handle(): int
    {
        if (KategoriOlahraga::query()->count() === 0) {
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

        if (
            Booking::query()->count() === 0
            && User::query()->where('role', 'admin')->exists()
            && User::query()->where('role', 'member')->exists()
        ) {
            $this->info('Menjalankan DemoBookingSeeder...');
            $this->call('db:seed', [
                '--class' => DemoBookingSeeder::class,
                '--force' => true,
            ]);
        }

        return self::SUCCESS;
    }
}
