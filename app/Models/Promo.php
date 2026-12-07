<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model voucher diskon (tabel `promo`): menyimpan kode, persen diskon, syarat minimal transaksi, kuota, dan masa berlaku.
 * Relasi 1:N ke tabel `booking`.
 */
class Promo extends Model
{
    use HasFactory;

    protected $table = 'promo';

    protected $fillable = [
        'kode_promo',
        'persen_diskon',
        'min_transaksi',
        'kuota',
        'berlaku_sampai',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'persen_diskon' => 'integer',
            'min_transaksi' => 'decimal:2',
            'kuota' => 'integer',
            'berlaku_sampai' => 'date',
            'status_aktif' => 'boolean',
        ];
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class, 'promo_id');
    }
}
