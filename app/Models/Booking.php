<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Model header transaksi pemesanan (tabel `booking`): menyimpan kode unik, total biaya/diskon/bayar, status, dan batas bayar 60 menit.
 * Relasi: milik 1 member & opsional 1 promo; memiliki banyak DetailBooking (1:N) dan maksimal 1 Pembayaran (1:1).
 */
/**
 * Model header transaksi pemesanan (tabel `booking`): menyimpan kode unik, total biaya, diskon,
 * status siklus hidup (7 status), dan batas bayar 60 menit.
 * Relasi: milik User (`member`) & Promo (opsional), punya banyak DetailBooking (1:N) dan 1 Pembayaran (1:1).
 */
class Booking extends Model
{
    use HasFactory;

    protected $table = 'booking';

    protected $fillable = [
        'kode_booking',
        'member_id',
        'promo_id',
        'tanggal_booking',
        'total_biaya',
        'potongan_diskon',
        'total_bayar',
        'status_booking',
        'batas_bayar',
        'reschedule_count',
        'rescheduled_at',
        'jadwal_sebelumnya',
        'email_selesai_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_booking' => 'date',
            'total_biaya' => 'decimal:2',
            'potongan_diskon' => 'decimal:2',
            'total_bayar' => 'decimal:2',
            'batas_bayar' => 'datetime',
            'reschedule_count' => 'integer',
            'rescheduled_at' => 'datetime',
            'email_selesai_sent_at' => 'datetime',
        ];
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function promo(): BelongsTo
    {
        return $this->belongsTo(Promo::class, 'promo_id');
    }

    public function detailBookings(): HasMany
    {
        return $this->hasMany(DetailBooking::class, 'booking_id');
    }

    public function pembayaran(): HasOne
    {
        return $this->hasOne(Pembayaran::class, 'booking_id');
    }

    public function refund(): HasOne
    {
        return $this->hasOne(Refund::class, 'booking_id');
    }

    public function ulasan(): HasOne
    {
        return $this->hasOne(Ulasan::class, 'booking_id');
    }
}
