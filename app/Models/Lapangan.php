<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Model data lapangan olahraga (tabel `lapangan`): menyimpan slug URL, tarif siang/malam, fasilitas JSON, dan status aktif.
 * Relasi: milik 1 KategoriOlahraga (N:1) dan terhubung ke banyak DetailBooking (1:N).
 */
class Lapangan extends Model
{
    use HasFactory;

    protected $table = 'lapangan';

    protected $fillable = [
        'kategori_id',
        'nama_lapangan',
        'slug',
        'lokasi',
        'permukaan',
        'ukuran',
        'kapasitas',
        'fasilitas',
        'deskripsi',
        'harga_siang',
        'harga_malam',
        'gambar',
        'status_aktif',
    ];

    protected function casts(): array
    {
        return [
            'fasilitas' => 'array',
            'harga_siang' => 'decimal:2',
            'harga_malam' => 'decimal:2',
            'status_aktif' => 'boolean',
        ];
    }

    public function scopeAktif(Builder $query): Builder
    {
        return $query->where('status_aktif', true);
    }

    public function gambarUrl(): ?string
    {
        return $this->gambar
            ? Storage::disk('public')->url($this->gambar)
            : null;
    }

    public function kategori(): BelongsTo
    {
        return $this->belongsTo(KategoriOlahraga::class, 'kategori_id');
    }

    public function detailBookings(): HasMany
    {
        return $this->hasMany(DetailBooking::class, 'lapangan_id');
    }

    public function ulasan(): HasMany
    {
        return $this->hasMany(Ulasan::class, 'lapangan_id');
    }
}
