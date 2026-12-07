<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model kategori cabang olahraga (tabel `kategori_olahraga`), misal Futsal, Badminton, Basket.
 * Relasi 1:N ke tabel `lapangan`.
 */
class KategoriOlahraga extends Model
{
    use HasFactory;

    protected $table = 'kategori_olahraga';

    protected $fillable = [
        'nama_kategori',
        'slug',
        'deskripsi',
    ];

    public function lapangan(): HasMany
    {
        return $this->hasMany(Lapangan::class, 'kategori_id');
    }
}
