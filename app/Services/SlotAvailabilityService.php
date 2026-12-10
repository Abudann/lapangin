<?php

namespace App\Services;

use App\Models\DetailBooking;
use Illuminate\Support\Carbon;

/**
 * Menyediakan data kalender 7 hari ke depan dan peta jam mana saja yang sudah terpesan
 * untuk komponen pemilih jadwal (slot picker) di halaman beranda dan detail lapangan.
 */
class SlotAvailabilityService
{
    public const OPEN_HOUR = 7;

    public const CLOSE_HOUR = 23;

    public const NIGHT_FROM = 18;

    /**
     * Membuat daftar N hari ke depan (default 7 hari) beserta label Bahasa Indonesia untuk tab tanggal.
     */
    public function upcomingDays(int $count = 7): array
    {
        $today = Carbon::now()->startOfDay();

        return collect(range(0, $count - 1))->map(function (int $offset) use ($today) {
            $date = $today->copy()->addDays($offset)->locale('id');

            return [
                'date' => $date->toDateString(),
                'weekday' => $offset === 0 ? 'Hari ini' : ($offset === 1 ? 'Besok' : $date->translatedFormat('l')),
                'day' => $date->format('d'),
                'month' => $date->translatedFormat('M'),
                'long' => $date->translatedFormat('l, d F Y'),
                'isToday' => $offset === 0,
            ];
        })->all();
    }

    /**
     * Mengembalikan daftar jam yang sudah terisi (angka 7..22) per tanggal Y-m-d untuk 1 lapangan.
     * Hanya booking aktif atau 'menunggu_bayar' yang belum lewat batas_bayar yang mengunci slot;
     * status dibatalkan/kedaluwarsa/ditolak otomatis dianggap kosong kembali.
     *
     * @param  array<int, string>  $dates
     * @return array<string, array<int, int>>
     */
    public function bookedHoursForDates(int $lapanganId, array $dates, ?int $ignoreBookingId = null): array
    {
        $dates = array_values(array_unique(array_filter($dates)));
        $result = array_fill_keys($dates, []);

        if ($dates === []) {
            return $result;
        }

        $now = now();

        $details = DetailBooking::query()
            ->where('lapangan_id', $lapanganId)
            ->when($ignoreBookingId !== null, fn ($query) => $query->where('booking_id', '!=', $ignoreBookingId))
            ->where(function ($query) use ($dates) {
                foreach ($dates as $date) {
                    $query->orWhereDate('tanggal_main', $date);
                }
            })
            ->whereHas('booking', function ($query) use ($now) {
                $query->whereIn('status_booking', ['menunggu_verifikasi', 'terkonfirmasi', 'selesai'])
                    ->orWhere(function ($q) use ($now) {
                        $q->where('status_booking', 'menunggu_bayar')
                            ->where('batas_bayar', '>', $now);
                    });
            })
            ->get(['tanggal_main', 'jam_mulai', 'jam_selesai']);

        // Urai rentang jam_mulai..jam_selesai tiap record detail_booking menjadi angka jam per 1 jam
        foreach ($details as $detail) {
            $dateKey = $detail->tanggal_main->toDateString();
            if (! array_key_exists($dateKey, $result)) {
                continue;
            }

            $startHour = (int) substr((string) $detail->jam_mulai, 0, 2);
            [$endH, $endM] = array_pad(explode(':', (string) $detail->jam_selesai), 2, '0');
            $endHour = (int) $endH;
            if ($endHour === 0 && $startHour > 0) {
                $endHour = 24;
            }
            if ((int) $endM > 0) {
                $endHour++;
            }

            for ($h = max(self::OPEN_HOUR, $startHour); $h < min(self::CLOSE_HOUR, $endHour); $h++) {
                $result[$dateKey][] = $h;
            }
        }

        foreach ($result as $dateKey => $hours) {
            $unique = array_values(array_unique($hours));
            sort($unique);
            $result[$dateKey] = $unique;
        }

        return $result;
    }
}
