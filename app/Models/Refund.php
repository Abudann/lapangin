<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Model pengajuan pengembalian dana (tabel `refund`), berelasi 1:1 dengan `booking`.
 * Menyimpan rekening tujuan member, alasan, status verifikasi admin, catatan, dan bukti transfer balik opsional.
 */
class Refund extends Model
{
    use HasFactory;

    protected $table = 'refund';

    protected $fillable = [
        'booking_id',
        'member_id',
        'admin_id',
        'nominal_refund',
        'bank_tujuan',
        'nomor_rekening',
        'atas_nama',
        'alasan',
        'status_refund',
        'bukti_refund',
        'catatan_admin',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'nominal_refund' => 'decimal:2',
            'processed_at' => 'datetime',
        ];
    }

    public function booking(): BelongsTo
    {
        return $this->belongsTo(Booking::class, 'booking_id');
    }

    public function member(): BelongsTo
    {
        return $this->belongsTo(User::class, 'member_id');
    }

    public function admin(): BelongsTo
    {
        return $this->belongsTo(User::class, 'admin_id');
    }

    public function buktiUrl(): ?string
    {
        if (! $this->bukti_refund) {
            return null;
        }

        if (str_starts_with($this->bukti_refund, 'http://') || str_starts_with($this->bukti_refund, 'https://')) {
            return $this->bukti_refund;
        }

        return Storage::disk('public')->url($this->bukti_refund);
    }

    public function isPdfProof(): bool
    {
        return str_ends_with(strtolower((string) $this->bukti_refund), '.pdf');
    }
}
