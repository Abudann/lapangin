<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Model bukti pembayaran DP 50% atau Lunas (tabel `pembayaran`), berelasi 1:1 dengan `booking`.
 * Menyimpan path file bukti transfer, nominal bayar, status verifikasi, admin verifikator, dan catatan penolakan.
 */
/**
 * Model bukti pembayaran transfer DP 50% / Lunas (tabel `pembayaran`, relasi 1:1 dengan `booking`).
 * Menyimpan file bukti, status verifikasi admin ('menunggu'/'diterima'/'ditolak'), dan catatan penolakan.
 */
class Pembayaran extends Model
{
    use HasFactory;

    protected $table = 'pembayaran';

    protected $fillable = [
        'booking_id',
        'metode_id',
        'admin_id',
        'jenis_bayar',
        'jumlah_bayar',
        'bukti_transfer',
        'tanggal_bayar',
        'status_verifikasi',
        'catatan_admin',
    ];

    protected function casts(): array
    {
        return [
            'jumlah_bayar' => 'decimal:2',
            'tanggal_bayar' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function buktiUrl(): ?string
    {
        if (! $this->bukti_transfer) {
            return null;
        }

        if (str_starts_with($this->bukti_transfer, 'http://') || str_starts_with($this->bukti_transfer, 'https://')) {
            return $this->bukti_transfer;
        }

        return Storage::disk('public')->url($this->bukti_transfer);
    }

    public function isPdfProof(): bool
    {
        return str_ends_with(strtolower((string) $this->bukti_transfer), '.pdf');
    }

    public function metode(): BelongsTo
    {
        return $this->belongsTo(MetodePembayaran::class, 'metode_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }
}
