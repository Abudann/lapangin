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

class BookingService
{
    public const PAYMENT_WINDOW_MINUTES = 60;

    public function __construct(
        private readonly PricingService $pricingService,
        private readonly PromoService $promoService,
    ) {}

    /**
     * Mengubah booking berstatus 'menunggu_bayar' yang melewati batas_bayar menjadi 'kedaluwarsa'
     * sekaligus mengembalikan kuota promo jika sebelumnya memakai promo.
     */
    public function expireOverdueBookings(): int
    {
        return DB::transaction(function (): int {
            $overdueBookings = Booking::query()
                ->where('status_booking', 'menunggu_bayar')
                ->whereNotNull('batas_bayar')
                ->where('batas_bayar', '<=', now())
                ->lockForUpdate()
                ->get();

            foreach ($overdueBookings as $booking) {
                $booking->update(['status_booking' => 'kedaluwarsa']);

                if ($booking->promo_id) {
                    Promo::query()
                        ->where('id', $booking->promo_id)
                        ->increment('kuota');
                }
            }

            return $overdueBookings->count();
        });
    }

    /**
     * Mengecek apakah rentang jam pada lapangan & tanggal tertentu bentrok dengan booking aktif.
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
     * Membuat transaksi booking multi-slot secara atomik di dalam DB::transaction().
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

        $normalizedSlots = array_values(array_unique(array_map('intval', $jamSlots)));
        sort($normalizedSlots);

        if ($normalizedSlots === []) {
            throw new DomainException('Pilih minimal satu slot jam terlebih dahulu.');
        }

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
            // Kunci record lapangan agar pemeriksaan bentrok untuk lapangan ini berjalan serial di DB transaksi.
            Lapangan::query()->whereKey($lapangan->id)->lockForUpdate()->first();

            foreach ($rincian['items'] as $item) {
                if ($this->isBentrok($lapangan->id, $tanggalString, $item['jam_mulai'], $item['jam_selesai'])) {
                    $label = substr($item['jam_mulai'], 0, 5) . '–' . substr($item['jam_selesai'], 0, 5);
                    throw new DomainException("Slot {$label} pada {$tanggalString} sudah dipesan orang lain. Silakan pilih jam lain.");
                }
            }

            $promoResult = $this->promoService->validasiPromo($kodePromo, $rincian['total_biaya']);
            if ($hasPromoInput && ! $promoResult['valid']) {
                throw new DomainException($promoResult['message']);
            }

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
     * Pembatalan booking oleh member sebelum pembayaran diterima/diverifikasi.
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
     * Pembatalan booking bermasalah oleh admin (FR-14).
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
     * Menandai booking terkonfirmasi sebagai selesai setelah jadwal berlangsung.
     */
    public function markAsCompleted(Booking $booking): Booking
    {
        if ($booking->status_booking !== 'terkonfirmasi') {
            throw new DomainException('Hanya booking berstatus terkonfirmasi yang dapat ditandai selesai.');
        }

        $booking->update(['status_booking' => 'selesai']);

        return $booking->fresh(['member', 'promo', 'detailBookings.lapangan', 'pembayaran']);
    }

    private function generateUniqueKodeBooking(): string
    {
        $prefix = 'BK-' . now()->format('Ymd') . '-';

        do {
            $kode = $prefix . strtoupper(Str::random(4));
        } while (Booking::query()->where('kode_booking', $kode)->exists());

        return $kode;
    }
}
