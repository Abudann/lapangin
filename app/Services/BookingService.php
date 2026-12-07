<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\Lapangan;
use App\Models\Promo;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Pusat logika bisnis transaksi pemesanan lapangan (siklus hidup booking).
 * Dipanggil oleh Controller agar Controller tetap ringkas dan logika ini bisa dites langsung lewat PHPUnit.
 */
class BookingService
{
    // Batas waktu upload bukti bayar setelah booking dibuat (60 menit)
    public const PAYMENT_WINDOW_MINUTES = 60;

    // Dependency Injection: Laravel otomatis menyuntikkan PricingService & PromoService saat kelas ini dipakai
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly PromoService $promoService,
    ) {}

    /**
     * Auto-expire booking 'menunggu_bayar' yang sudah melewati batas_bayar -> ubah ke 'kedaluwarsa'
     * dan kembalikan kuota promo (jika pakai promo), sekaligus menyinkronkan booking Lunas
     * yang jadwal mainnya telah lewat menjadi 'selesai' tanpa perlu cron job terpisah.
     */
    public function expireOverdueBookings(): int
    {
        $expiredCount = DB::transaction(function (): int {
            $overdueBookings = Booking::query()
                ->where('status_booking', 'menunggu_bayar')
                ->whereNotNull('batas_bayar')
                ->where('batas_bayar', '<=', now())
                ->lockForUpdate() // kunci baris agar tidak diproses ganda oleh 2 request bersamaan
                ->get();

            foreach ($overdueBookings as $booking) {
                $booking->update(['status_booking' => 'kedaluwarsa']);

                // Kembalikan 1 kuota promo karena booking gagal dibayar tepat waktu
                if ($booking->promo_id) {
                    Promo::query()
                        ->where('id', $booking->promo_id)
                        ->increment('kuota');
                }
            }

            return $overdueBookings->count();
        });

        // Sekalian tandai selesai otomatis khusus booking bayar 'lunas' yang jam mainnya sudah lewat
        $this->completeFinishedLunasBookings();

        return $expiredCount;
    }

    /**
     * Auto-selesai khusus booking 'terkonfirmasi' yang pembayarannya sudah 'lunas' (diterima)
     * dan seluruh slot jam bermainnya telah melewati waktu saat ini.
     * Booking berjenis 'dp' sengaja tetap 'terkonfirmasi' agar admin bisa memastikan pelunasan sisa 50% di lokasi.
     */
    public function completeFinishedLunasBookings(): int
    {
        $now = now();
        $today = $now->toDateString();

        return DB::transaction(function () use ($now, $today): int {
            // Saring kandidat dulu di SQL: hanya status 'terkonfirmasi', bayar 'lunas' diterima,
            // dan punya jadwal main hari ini atau sebelumnya (kompatibel MariaDB, PostgreSQL, dan SQLite).
            $candidates = Booking::query()
                ->with('detailBookings')
                ->where('status_booking', 'terkonfirmasi')
                ->whereHas('pembayaran', function ($query) {
                    $query->where('jenis_bayar', 'lunas')
                        ->where('status_verifikasi', 'diterima');
                })
                ->whereHas('detailBookings', function ($query) use ($today) {
                    $query->whereDate('tanggal_main', '<=', $today);
                })
                ->lockForUpdate()
                ->get();

            $completedCount = 0;

            foreach ($candidates as $booking) {
                $latestEnd = $this->resolveLatestSlotEnd($booking);

                // Hanya tandai selesai jika seluruh slot bermain pada booking ini sudah lewat
                if ($latestEnd !== null && $latestEnd->lte($now)) {
                    $booking->update(['status_booking' => 'selesai']);
                    $completedCount++;
                }
            }

            return $completedCount;
        });
    }

    /**
     * Mengecek bentrok jadwal memakai rumus irisan interval:
     * jam_mulai_lama < jam_selesai_baru DAN jam_selesai_lama > jam_mulai_baru.
     * Hanya booking aktif (menunggu_verifikasi, terkonfirmasi, selesai) atau menunggu_bayar yang belum expired
     * yang dianggap mengunci slot.
     */
    public function isBentrok(
        int $lapanganId,
        string $tanggalMain,
        string $jamMulai,
        string $jamSelesai,
        ?int $ignoreBookingId = null
    ): bool {
        $now = now();

        return DetailBooking::query()
            ->where('lapangan_id', $lapanganId)
            ->when($ignoreBookingId !== null, fn ($q) => $q->where('booking_id', '!=', $ignoreBookingId))
            ->whereDate('tanggal_main', $tanggalMain)
            ->where('jam_mulai', '<', $jamSelesai)
            ->where('jam_selesai', '>', $jamMulai)
            ->whereHas('booking', function ($query) use ($now) {
                $query->whereIn('status_booking', ['menunggu_verifikasi', 'terkonfirmasi', 'selesai'])
                    ->orWhere(function ($q) use ($now) {
                        $q->where('status_booking', 'menunggu_bayar')
                            ->where('batas_bayar', '>', $now);
                    });
            })
            ->exists();
    }

    /**
     * Membuat transaksi booking multi-slot secara atomik (semua berhasil atau semua rollback).
     * Menggabungkan: validasi aturan main -> hitung tarif -> cek bentrok (lockForUpdate) -> potong kuota promo -> simpan header & detail.
     *
     * @param  array<int, int|string>  $jamSlots
     */
    public function createBooking(
        User $member,
        Lapangan $lapangan,
        string $tanggalMain,
        array $jamSlots,
        ?string $kodePromo = null
    ): Booking {
        // Bersihkan dulu booking kadaluwarsa supaya slot yang hangus bisa langsung dipesan ulang
        $this->expireOverdueBookings();

        if (! $member->isMember()) {
            throw new DomainException('Hanya akun member yang dapat membuat pemesanan lapangan.');
        }

        if (! $lapangan->status_aktif) {
            throw new DomainException('Lapangan sedang dalam perawatan dan tidak menerima pemesanan.');
        }

        $targetDate = Carbon::parse($tanggalMain)->startOfDay();
        $today = now()->startOfDay();

        if ($targetDate->lt($today)) {
            throw new DomainException('Tanggal bermain tidak boleh di masa lalu.');
        }

        // Rapikan input slot jam: ubah ke int, buang duplikat, dan urutkan dari jam paling awal
        $normalizedSlots = array_values(array_unique(array_map('intval', $jamSlots)));
        sort($normalizedSlots);

        if ($normalizedSlots === []) {
            throw new DomainException('Pilih minimal satu slot jam terlebih dahulu.');
        }

        // Jika main hari ini, tolak jam yang sudah mulai atau lewat dari jam sekarang
        if ($targetDate->isSameDay($today)) {
            $currentHour = (int) now()->format('G');
            foreach ($normalizedSlots as $jam) {
                if ($jam <= $currentHour) {
                    throw new DomainException('Slot jam yang sudah dimulai atau terlewat tidak dapat dipesan.');
                }
            }
        }

        try {
            $rincian = $this->pricingService->hitungRincianSlots($lapangan, $normalizedSlots);
        } catch (InvalidArgumentException $e) {
            throw new DomainException($e->getMessage(), 0, $e);
        }

        $tanggalString = $targetDate->toDateString();
        $hasPromoInput = trim((string) $kodePromo) !== '';

        return DB::transaction(function () use ($member, $lapangan, $tanggalString, $rincian, $kodePromo, $hasPromoInput): Booking {
            // Kunci record lapangan (pessimistic lock) agar jika 2 user klik pesan di detik sama,
            // pengecekan bentrok antre bergantian dan tidak terjadi double-booking.
            Lapangan::query()->whereKey($lapangan->id)->lockForUpdate()->first();

            foreach ($rincian['items'] as $item) {
                if ($this->isBentrok($lapangan->id, $tanggalString, $item['jam_mulai'], $item['jam_selesai'])) {
                    $label = substr($item['jam_mulai'], 0, 5) . '–' . substr($item['jam_selesai'], 0, 5);
                    throw new DomainException("Slot {$label} pada {$tanggalString} sudah dipesan orang lain. Silakan pilih jam lain.");
                }
            }

            // Validasi promo di server (tidak hanya mengandalkan preview dari browser)
            $promoResult = $this->promoService->validasiPromo($kodePromo, $rincian['total_biaya']);
            if ($hasPromoInput && ! $promoResult['valid']) {
                throw new DomainException($promoResult['message']);
            }

            // Kurangi kuota promo secara atomik dengan syarat kuota > 0 agar tidak minus saat rebutan
            $promo = $promoResult['promo'];
            if ($promo !== null) {
                $decremented = Promo::query()
                    ->where('id', $promo->id)
                    ->where('status_aktif', true)
                    ->where('kuota', '>', 0)
                    ->whereDate('berlaku_sampai', '>=', now()->toDateString())
                    ->decrement('kuota');

                if ($decremented === 0) {
                    throw new DomainException('Kuota kode promo baru saja habis.');
                }
            }

            // Simpan header transaksi ke tabel 'booking'
            $booking = Booking::create([
                'kode_booking' => $this->generateUniqueKodeBooking(),
                'member_id' => $member->id,
                'promo_id' => $promo?->id,
                'tanggal_booking' => now()->toDateString(),
                'total_biaya' => $rincian['total_biaya'],
                'potongan_diskon' => $promoResult['potongan'],
                'total_bayar' => $promoResult['total_bayar'],
                'status_booking' => 'menunggu_bayar',
                'batas_bayar' => now()->addMinutes(self::PAYMENT_WINDOW_MINUTES),
            ]);

            // Simpan masing-masing slot jam ke tabel 'detail_booking' (1 baris = 1 jam)
            foreach ($rincian['items'] as $item) {
                DetailBooking::create([
                    'booking_id' => $booking->id,
                    'lapangan_id' => $lapangan->id,
                    'tanggal_main' => $tanggalString,
                    'jam_mulai' => $item['jam_mulai'],
                    'jam_selesai' => $item['jam_selesai'],
                    'durasi_jam' => $item['durasi_jam'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            return $booking->fresh(['member', 'promo', 'detailBookings.lapangan', 'pembayaran']);
        });
    }

    /**
     * Pembatalan oleh member: hanya boleh untuk booking milik sendiri yang belum diverifikasi (menunggu_bayar / ditolak).
     */
    public function cancelByMember(Booking $booking, User $member): Booking
    {
        if ((int) $booking->member_id !== (int) $member->id) {
            throw new DomainException('Anda tidak memiliki izin untuk membatalkan booking ini.');
        }

        return $this->cancelWithAllowedStatuses(
            $booking,
            ['menunggu_bayar', 'ditolak'],
            'Hanya booking menunggu pembayaran atau ditolak yang dapat dibatalkan.'
        );
    }

    /**
     * Pembatalan oleh admin: boleh membatalkan termasuk yang sudah terkonfirmasi (kasus operasional/refund).
     */
    public function cancelByAdmin(Booking $booking): Booking
    {
        return $this->cancelWithAllowedStatuses(
            $booking,
            ['menunggu_bayar', 'menunggu_verifikasi', 'terkonfirmasi', 'ditolak'],
            'Booking dengan status saat ini tidak dapat dibatalkan.'
        );
    }

    /**
     * Logika pembatalan terpusat: kunci record, ubah status ke 'dibatalkan', dan kembalikan kuota promo.
     *
     * @param  array<int, string>  $allowedStatuses
     */
    private function cancelWithAllowedStatuses(Booking $booking, array $allowedStatuses, string $errorMessage): Booking
    {
        return DB::transaction(function () use ($booking, $allowedStatuses, $errorMessage): Booking {
            $locked = Booking::query()->whereKey($booking->id)->lockForUpdate()->firstOrFail();

            if (! in_array($locked->status_booking, $allowedStatuses, true)) {
                throw new DomainException($errorMessage);
            }

            $locked->update(['status_booking' => 'dibatalkan']);

            if ($locked->promo_id) {
                Promo::query()
                    ->where('id', $locked->promo_id)
                    ->increment('kuota');
            }

            return $locked->fresh(['member', 'promo', 'detailBookings.lapangan', 'pembayaran']);
        });
    }

    /**
     * Menandai booking 'terkonfirmasi' menjadi 'selesai' secara manual oleh admin.
     * Diperlukan terutama untuk booking berjenis DP 50% (tidak otomatis selesai agar admin bisa
     * memastikan pelunasan sisa 50% di lokasi), sedangkan booking Lunas otomatis selesai lewat jam main.
     */
    public function markAsCompleted(Booking $booking): Booking
    {
        if ($booking->status_booking !== 'terkonfirmasi') {
            throw new DomainException('Hanya booking berstatus terkonfirmasi yang dapat ditandai selesai.');
        }

        $booking->update(['status_booking' => 'selesai']);

        return $booking->fresh(['member', 'promo', 'detailBookings.lapangan', 'pembayaran']);
    }

    /**
     * Menghitung waktu berakhir paling akhir dari seluruh slot detail_booking milik satu transaksi.
     */
    private function resolveLatestSlotEnd(Booking $booking): ?Carbon
    {
        $latestEnd = null;
        $tz = config('app.timezone');

        foreach ($booking->detailBookings as $detail) {
            if (! $detail->tanggal_main) {
                continue;
            }

            $dateStr = $detail->tanggal_main->toDateString();
            $jamSelesai = (string) $detail->jam_selesai;
            $jamMulai = (string) $detail->jam_mulai;

            // Normalisasi jam selesai '24:00' atau '00:00' (bila mulai setelah 00:00) ke tengah malam hari berikutnya
            if (str_starts_with($jamSelesai, '24:00') || (str_starts_with($jamSelesai, '00:00') && ! str_starts_with($jamMulai, '00:00'))) {
                $slotEnd = Carbon::parse($dateStr, $tz)->addDay()->startOfDay();
            } else {
                $slotEnd = Carbon::parse("{$dateStr} {$jamSelesai}", $tz);
            }

            if ($latestEnd === null || $slotEnd->gt($latestEnd)) {
                $latestEnd = $slotEnd;
            }
        }

        return $latestEnd;
    }

    /**
     * Membuat kode booking unik berformat BK-YYYYMMDD-XXXX (4 karakter acak) dengan cek duplikasi ke DB.
     */
    private function generateUniqueKodeBooking(): string
    {
        $prefix = 'BK-' . now()->format('Ymd') . '-';

        do {
            $kode = $prefix . strtoupper(Str::random(4));
        } while (Booking::query()->where('kode_booking', $kode)->exists());

        return $kode;
    }
}
