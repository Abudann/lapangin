<?php

namespace App\Services;

use App\Models\Lapangan;
use InvalidArgumentException;

/**
 * Pusat perhitungan tarif sewa lapangan (siang vs malam) dan nominal bayar (DP 50% vs Lunas 100%).
 * Menjadi objek pengujian White Box Testing di laporan PSBO.
 */
class PricingService
{
    public const OPEN_HOUR = 7;          // jam buka 07:00

    public const CLOSE_HOUR = 23;        // jam tutup 23:00 (slot terakhir 22:00–23:00)

    public const NIGHT_START_HOUR = 18;  // mulai 18:00 berlaku tarif malam

    public const DP_RATIO = 0.5;         // uang muka 50%

    /**
     * Menghitung tarif 1 jam berdasarkan jam mulai: siang (< 18:00) atau malam (>= 18:00).
     * Diuji White Box dengan 3 jalur independen (V(G) = 3): di luar jam operasional, tarif siang, tarif malam.
     */
    public function hitungTarifPerJam(Lapangan $lapangan, int $jamMulai): float
    {
        if ($jamMulai < self::OPEN_HOUR || $jamMulai >= self::CLOSE_HOUR) {
            throw new InvalidArgumentException("Jam mulai {$jamMulai}:00 berada di luar jam operasional.");
        }

        return $jamMulai >= self::NIGHT_START_HOUR
            ? (float) $lapangan->harga_malam
            : (float) $lapangan->harga_siang;
    }

    /**
     * Memecah daftar jam yang dipilih user (misal [17, 18]) menjadi rincian item per jam + total biaya.
     * Berguna saat user booking lintas tarif (misal 17:00 tarif siang + 18:00 tarif malam dalam 1 transaksi).
     *
     * @param  array<int, int|string>  $jamSlots
     * @return array{
     *     items: array<int, array{
     *         jam_mulai_int: int,
     *         jam_mulai: string,
     *         jam_selesai: string,
     *         durasi_jam: int,
     *         subtotal: float,
     *         is_malam: bool,
     *     }>,
     *     total_biaya: float,
     * }
     */
    public function hitungRincianSlots(Lapangan $lapangan, array $jamSlots): array
    {
        // Buang slot duplikat dan urutkan menaik sebelum dihitung
        $normalized = array_values(array_unique(array_map('intval', $jamSlots)));
        sort($normalized);

        if ($normalized === []) {
            throw new InvalidArgumentException('Daftar slot jam tidak boleh kosong.');
        }

        $items = [];
        $totalBiaya = 0.0;

        foreach ($normalized as $jam) {
            $tarif = round($this->hitungTarifPerJam($lapangan, $jam), 2);
            $items[] = [
                'jam_mulai_int' => $jam,
                'jam_mulai' => sprintf('%02d:00:00', $jam),
                'jam_selesai' => sprintf('%02d:00:00', $jam + 1),
                'durasi_jam' => 1,
                'subtotal' => $tarif,
                'is_malam' => $jam >= self::NIGHT_START_HOUR,
            ];
            $totalBiaya += $tarif;
        }

        return [
            'items' => $items,
            'total_biaya' => round($totalBiaya, 2),
        ];
    }

    /**
     * Menghitung nominal yang harus ditransfer member berdasarkan jenis bayar ('dp' 50% atau 'lunas' 100%).
     */
    public function hitungJumlahBayar(float $totalBayar, string $jenisBayar): float
    {
        $total = max(0.0, round($totalBayar, 2));

        return match ($jenisBayar) {
            'dp' => round($total * self::DP_RATIO, 2),
            'lunas' => $total,
            default => throw new InvalidArgumentException("Jenis pembayaran '{$jenisBayar}' tidak dikenali."),
        };
    }
}
