<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model rekening/e-wallet tujuan transfer (tabel `metode_pembayaran`).
 * Relasi 1:N ke tabel `pembayaran`.
 */
/**
 * Model metode pembayaran (tabel `metode_pembayaran`): daftar rekening bank & e-wallet tujuan transfer.
 * Relasi 1:N ke tabel `pembayaran`.
 */
class MetodePembayaran extends Model
{
    use HasFactory;

    protected $table = 'metode_pembayaran';

    protected $fillable = [
        'nama_metode',
        'nomor_rekening',
        'atas_nama',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'status_aktif' => 'boolean',
        ];
    }

    public function pembayaran(): HasMany
    {
        return $this->hasMany(Pembayaran::class, 'metode_id');
    }
}
