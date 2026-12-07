<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

/**
 * Model pengguna (tabel `users`) dengan pola Single Table Inheritance lewat kolom `role` ('admin' / 'member').
 * Relasi: 1 member memiliki banyak Booking; 1 admin dapat memverifikasi banyak Pembayaran.
 */
class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'nama',
        'email',
        'password',
        'no_telp',
        'foto_profil',
        'role',
        'kode_admin',
        'alamat',
        'tanggal_daftar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed', // otomatis di-hash (Bcrypt) setiap kali disimpan
            'tanggal_daftar' => 'date',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMember(): bool
    {
        return $this->role === 'member';
    }

    public function initials(): string
    {
        $words = preg_split('/\s+/', trim((string) $this->nama), -1, PREG_SPLIT_NO_EMPTY);
        if (count($words) >= 2) {
            return strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
        }

        return strtoupper(mb_substr($words[0] ?? 'U', 0, 2));
    }

    public function avatarUrl(): ?string
    {
        return $this->foto_profil
            ? Storage::disk('public')->url($this->foto_profil)
            : null;
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'member_id');
    }

    public function verifikasiPembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'admin_id');
    }
}
