<?php

namespace App\Services;

use App\Models\Promo;

class PromoService
{
    /**
     * Memvalidasi kode promo dan menghitung potongan serta total akhir.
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

        if ($normalized === '') {
            return [
                'valid' => true,
                'promo' => null,
                'potongan' => 0.0,
                'total_bayar' => $total,
                'message' => '',
            ];
        }

        $promo = Promo::query()
            ->whereRaw('UPPER(kode_promo) = ?', [$normalized])
            ->first();

        if (! $promo) {
            return $this->invalid(null, $total, 'Kode promo tidak ditemukan.');
        }

        if (! $promo->status_aktif) {
            return $this->invalid($promo, $total, 'Kode promo sedang tidak aktif.');
        }

        if ($promo->berlaku_sampai->copy()->endOfDay()->lt(now())) {
            return $this->invalid($promo, $total, 'Masa berlaku kode promo sudah habis.');
        }

        if ((int) $promo->kuota <= 0) {
            return $this->invalid($promo, $total, 'Kuota kode promo sudah habis.');
        }

        if ($total < (float) $promo->min_transaksi) {
            $minFormatted = 'Rp' . number_format((float) $promo->min_transaksi, 0, ',', '.');

            return $this->invalid(
                $promo,
                $total,
                "Promo {$promo->kode_promo} membutuhkan minimal transaksi {$minFormatted}."
            );
        }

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
