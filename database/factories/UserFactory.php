<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\User>
 */
class UserFactory extends Factory
{
    protected static ?string $password;

    public function definition(): array
    {
        return [
            'nama' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'no_telp' => '08'.fake()->numerify('##########'),
            'role' => 'member',
            'alamat' => fake()->address(),
            'tanggal_daftar' => now()->toDateString(),
            'remember_token' => Str::random(10),
        ];
    }

    public function admin(string $kodeAdmin = 'ADM-001'): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'admin',
            'kode_admin' => $kodeAdmin,
            'alamat' => null,
        ]);
    }

    public function member(): static
    {
        return $this->state(fn (array $attributes) => [
            'role' => 'member',
            'kode_admin' => null,
        ]);
    }

    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
