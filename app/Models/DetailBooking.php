<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Model rincian slot jam per transaksi booking (tabel `detail_booking`): 1 baris = 1 slot (1 jam) di lapangan & tanggal tertentu.
 * Memungkinkan 1 transaksi booking berisi beberapa slot sekaligus (termasuk campuran tarif siang dan malam).
 */
/**
 * Model rincian slot per jam dalam satu transaksi (tabel `detail_booking`):
 * tanggal main, jam mulai–selesai, durasi, dan subtotal tarif siang/malam.
 * Relasi N:1 ke `booking` dan N:1 ke `lapangan`.
 */
class DetailBooking extends Model
{
    use HasFactory;

    protected $table = 'detail_booking';

    protected $fillable = [
        'booking_id',
        'lapangan_id',
        'tanggal_main',
        'jam_mulai',
        'jam_selesai',
        'durasi_jam',
        'subtotal',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_main' => 'date',
            'durasi_jam' => 'integer',
            'subtotal' => 'decimal:2',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function lapangan(): BelongsTo
    {
        return $this->belongsTo(Lapangan::class, 'lapangan_id');
    }
}
