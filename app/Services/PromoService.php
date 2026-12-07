<?php

namespace App\Services;

use App\Models\Promo;

/**
 * Validasi berantai untuk kode promo dan perhitungan potongan diskon.
 * Dipakai di dua tempat: preview promo (AJAX saat pilih jadwal) dan finalisasi saat simpan booking.
 */
class PromoService
{
    /**
     * Memvalidasi kode promo melalui 6 pengecekan berurutan -> menghasilkan 7 jalur independen (White Box V(G) = 7):
     * 1. Kode kosong (tanpa promo)  2. Tidak ditemukan  3. Nonaktif  4. Kedaluwarsa
     * 5. Kuota habis                6. Di bawah minimal transaksi    7. Valid & dihitung potongannya.
     *
     * @return array{
     *     valid: bool,
     *     promo: ?Promo,
     *     potongan: float,
     *     total_bayar: float,
     *     message: string,
     * }
     */
    public function validasiPromo(?string $kodePromo, float $totalBiaya): array
    {
        $total = max(0.0, round($totalBiaya, 2));
        $normalized = strtoupper(trim((string) $kodePromo));

        // Cek 1: user tidak mengisi kode promo -> tetap valid tanpa diskon
        if ($normalized === '') {
            return [
                'valid' => true,
                'promo' => null,
                'potongan' => 0.0,
                'total_bayar' => $total,
                'message' => '',
            ];
        }

        // Cari kode promo secara case-insensitive (UPPER) agar aman di MariaDB maupun PostgreSQL
        $promo = Promo::query()
            ->whereRaw('UPPER(kode_promo) = ?', [$normalized])
            ->first();

        // Cek 2: kode tidak ada di tabel promo
        if (! $promo) {
            return $this->invalid(null, $total, 'Kode promo tidak ditemukan.');
        }

        // Cek 3: promo dinonaktifkan oleh admin
        if (! $promo->status_aktif) {
            return $this->invalid($promo, $total, 'Kode promo sedang tidak aktif.');
        }

        // Cek 4: lewat tanggal berlaku_sampai (masih berlaku sampai pukul 23:59:59 tanggal tersebut)
        if ($promo->berlaku_sampai->copy()->endOfDay()->lt(now())) {
            return $this->invalid($promo, $total, 'Masa berlaku kode promo sudah habis.');
        }

        // Cek 5: kuota pemakaian sudah 0
        if ((int) $promo->kuota <= 0) {
            return $this->invalid($promo, $total, 'Kuota kode promo sudah habis.');
        }

        // Cek 6: total transaksi belum memenuhi syarat minimal transaksi
        if ($total < (float) $promo->min_transaksi) {
            $minFormatted = 'Rp' . number_format((float) $promo->min_transaksi, 0, ',', '.');

            return $this->invalid(
                $promo,
                $total,
                "Promo {$promo->kode_promo} membutuhkan minimal transaksi {$minFormatted}."
            );
        }

        // Lolos semua cek: hitung potongan persen (dibatasi maksimal sebesar total biaya agar tidak minus)
        $potongan = round($total * ((int) $promo->persen_diskon / 100), 2);
        $potongan = min($potongan, $total);
        $totalBayar = max(0.0, round($total - $potongan, 2));

        return [
            'valid' => true,
            'promo' => $promo,
            'potongan' => $potongan,
            'total_bayar' => $totalBayar,
            'message' => "Promo {$promo->kode_promo} ({$promo->persen_diskon}%) berhasil diterapkan.",
        ];
    }

    /**
     * Format respons seragam ketika salah satu syarat promo tidak terpenuhi.
     */
    private function invalid(?Promo $promo, float $total, string $message): array
    {
        return [
            'valid' => false,
            'promo' => $promo,
            'potongan' => 0.0,
            'total_bayar' => $total,
            'message' => $message,
        ];
    }
}
