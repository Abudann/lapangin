<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $adminPassword = env('SEED_ADMIN_PASSWORD') ?: Str::password(14, symbols: false);
        $memberPassword = env('SEED_MEMBER_PASSWORD') ?: Str::password(14, symbols: false);

        User::updateOrCreate(
            ['email' => 'admin@lapangin.test'],
            [
                'nama' => 'Admin Arena',
                'password' => Hash::make($adminPassword),
                'no_telp' => '081200000001',
                'role' => 'admin',
                'kode_admin' => 'ADM-001',
                'alamat' => null,
                'tanggal_daftar' => now()->toDateString(),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'member@lapangin.test'],
            [
                'nama' => 'Budi Santoso',
                'password' => Hash::make($memberPassword),
                'no_telp' => '081234567890',
                'role' => 'member',
                'kode_admin' => null,
                'alamat' => 'Jl. Jatiwaringin Raya No. 18, Jakarta Timur',
                'tanggal_daftar' => now()->toDateString(),
                'email_verified_at' => now(),
            ]
        );

        User::updateOrCreate(
            ['email' => 'rizky@lapangin.test'],
            [
                'nama' => 'Rizky Pratama',
                'password' => Hash::make($memberPassword),
                'no_telp' => '081298765432',
                'role' => 'member',
                'kode_admin' => null,
                'alamat' => 'Jl. Kalimalang No. 45, Bekasi',
                'tanggal_daftar' => now()->toDateString(),
                'email_verified_at' => now(),
            ]
        );

        if (! app()->environment('testing')) {
            $credPath = base_path('.credentials.local');
            $content = implode("\n", [
                '# Akun Lokal LapangIn (dihasilkan oleh UserSeeder, diabaikan oleh .gitignore)',
                'ADMIN_EMAIL=admin@lapangin.test',
                "ADMIN_PASSWORD={$adminPassword}",
                'MEMBER_1_EMAIL=member@lapangin.test',
                'MEMBER_2_EMAIL=rizky@lapangin.test',
                "MEMBER_PASSWORD={$memberPassword}",
                '',
            ]);
            file_put_contents($credPath, $content);
            @chmod($credPath, 0600);
        }
    }
}
