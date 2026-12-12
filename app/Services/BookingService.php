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

    // Minimal selisih hari kalender menuju hari main agar boleh refund / reschedule (H-3 ke atas; masuk H-2 terkunci)
    public const MIN_DAYS_BEFORE_PLAY = 3;

    // Batas maksimal perubahan jadwal per transaksi booking
    public const MAX_RESCHEDULE_COUNT = 1;

    // Rentang hari ke depan yang dibuka untuk pemilihan jadwal baru saat reschedule
    public const RESCHEDULE_HORIZON_DAYS = 14;

    // Dependency Injection: Laravel otomatis menyuntikkan PricingService, PromoService & BookingMailService saat kelas ini dipakai
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly PromoService $promoService,
        private readonly BookingMailService $bookingMailService,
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

        /** @var array<int, Booking> $toNotify */
        $toNotify = [];

        $completedCount = DB::transaction(function () use ($now, $today, &$toNotify): int {
            // Saring kandidat dulu di SQL: hanya status 'terkonfirmasi', bayar 'lunas' diterima,
            // dan punya jadwal main hari ini atau sebelumnya (kompatibel MariaDB, PostgreSQL, dan SQLite).
            $candidates = Booking::query()
                ->with(['member', 'detailBookings.lapangan', 'pembayaran'])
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
                    $shouldNotify = $booking->email_selesai_sent_at === null;
                    $booking->update([
                        'status_booking' => 'selesai',
                        'email_selesai_sent_at' => $booking->email_selesai_sent_at ?? $now,
                    ]);
                    $completedCount++;

                    if ($shouldNotify) {
                        $toNotify[] = $booking;
                    }
                }
            }

            return $completedCount;
        });

        // Kirim notifikasi email SETELAH transaksi DB commit agar tidak menahan row lock saat koneksi SMTP
        foreach ($toNotify as $completedBooking) {
            $this->bookingMailService->sendBookingCompleted($completedBooking, true);
        }

        return $completedCount;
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
        $shouldNotify = false;

        $completed = DB::transaction(function () use ($booking, &$shouldNotify): Booking {
            $locked = Booking::query()
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_booking !== 'terkonfirmasi') {
                throw new DomainException('Hanya booking berstatus terkonfirmasi yang dapat ditandai selesai.');
            }

            $shouldNotify = $locked->email_selesai_sent_at === null;

            $locked->update([
                'status_booking' => 'selesai',
                'email_selesai_sent_at' => $locked->email_selesai_sent_at ?? now(),
            ]);

            return $locked->fresh(['member', 'promo', 'detailBookings.lapangan', 'pembayaran']);
        });

        if ($shouldNotify) {
            $this->bookingMailService->sendBookingCompleted($completed, false);
        }

        return $completed;
    }

    /**
     * Menghitung selisih hari kalender dari hari ini menuju tanggal main paling awal pada booking.
     * Nilai 3 = H-3 (masih bisa refund/reschedule), 2 = H-2 (sudah terkunci), 0 = Hari H, negatif = lewat.
     */
    public function daysUntilPlay(Booking $booking): ?int
    {
        $details = $booking->relationLoaded('detailBookings')
            ? $booking->detailBookings
            : $booking->detailBookings()->get();

        $earliestDate = $details
            ->pluck('tanggal_main')
            ->filter()
            ->sort()
            ->first();

        if (! $earliestDate) {
            return null;
        }

        $playDay = Carbon::parse($earliestDate)->startOfDay();
        $today = now()->startOfDay();

        return (int) $today->diffInDays($playDay, false);
    }

    /**
     * Mengembalikan true jika hari ini masih sebelum batas H-2 (minimal H-3 / selisih >= 3 hari kalender).
     */
    public function isBeforeHMinus2(Booking $booking): bool
    {
        $days = $this->daysUntilPlay($booking);

        return $days !== null && $days >= self::MIN_DAYS_BEFORE_PLAY;
    }

    /**
     * Mengecek kelayakan perubahan jadwal (reschedule) untuk sebuah booking.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public function canReschedule(Booking $booking): array
    {
        if ($booking->status_booking !== 'terkonfirmasi') {
            return [
                'allowed' => false,
                'reason' => 'Perubahan jadwal hanya tersedia untuk booking berstatus terkonfirmasi.',
            ];
        }

        if ((int) $booking->reschedule_count >= self::MAX_RESCHEDULE_COUNT) {
            return [
                'allowed' => false,
                'reason' => 'Booking ini sudah pernah diubah jadwalnya (maksimal 1 kali per booking).',
            ];
        }

        if ($booking->refund?->status_refund === 'menunggu') {
            return [
                'allowed' => false,
                'reason' => 'Tidak dapat mengubah jadwal karena pengajuan refund sedang menunggu peninjauan admin.',
            ];
        }

        if (! $this->isBeforeHMinus2($booking)) {
            return [
                'allowed' => false,
                'reason' => 'Perubahan jadwal sudah ditutup karena jadwal bermain telah memasuki batas H-2.',
            ];
        }

        $lapangan = $booking->detailBookings->first()?->lapangan;
        if (! $lapangan || ! $lapangan->status_aktif) {
            return [
                'allowed' => false,
                'reason' => 'Lapangan sedang tidak aktif sehingga perubahan jadwal tidak tersedia.',
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    /**
     * Mengubah jadwal (tanggal & slot jam) booking terkonfirmasi milik member secara atomik (Opsi A):
     * - Minimal sebelum H-2 (>= 3 hari kalender sebelum jadwal awal) & maksimal 1x per booking.
     * - Pada lapangan yang sama, durasi jam sama, dan total tarif sama persis (menjaga validitas DP/promo).
     * - Memakai DB::transaction() + lockForUpdate() + isBentrok(..., ignoreBookingId) agar bebas double-booking.
     *
     * @param  array<int, int|string>  $jamSlots
     */
    public function rescheduleBooking(
        Booking $booking,
        User $member,
        string $tanggalBaru,
        array $jamSlots
    ): Booking {
        $this->expireOverdueBookings();

        if ((int) $booking->member_id !== (int) $member->id) {
            throw new DomainException('Anda tidak memiliki izin untuk mengubah jadwal booking ini.');
        }

        $booking->loadMissing(['detailBookings.lapangan', 'refund']);
        $eligibility = $this->canReschedule($booking);
        if (! $eligibility['allowed']) {
            throw new DomainException($eligibility['reason'] ?? 'Booking ini tidak dapat diubah jadwalnya.');
        }

        $oldDetails = $booking->detailBookings->sortBy('jam_mulai')->values();
        $lapangan = $oldDetails->first()?->lapangan;
        if (! $lapangan) {
            throw new DomainException('Data lapangan pada booking tidak ditemukan.');
        }

        $targetDate = Carbon::parse($tanggalBaru)->startOfDay();
        $today = now()->startOfDay();
        $maxDate = $today->copy()->addDays(self::RESCHEDULE_HORIZON_DAYS - 1);

        if ($targetDate->lt($today)) {
            throw new DomainException('Tanggal bermain baru tidak boleh di masa lalu.');
        }

        if ($targetDate->gt($maxDate)) {
            throw new DomainException('Tanggal bermain baru maksimal 14 hari ke depan.');
        }

        $normalizedSlots = array_values(array_unique(array_map('intval', $jamSlots)));
        sort($normalizedSlots);

        if ($normalizedSlots === []) {
            throw new DomainException('Pilih slot jam baru terlebih dahulu.');
        }

        if (count($normalizedSlots) !== $oldDetails->count()) {
            throw new DomainException("Jumlah slot jam baru harus sama dengan pesanan awal ({$oldDetails->count()} jam).");
        }

        if ($targetDate->isSameDay($today)) {
            $currentHour = (int) now()->format('G');
            foreach ($normalizedSlots as $jam) {
                if ($jam <= $currentHour) {
                    throw new DomainException('Slot jam yang sudah dimulai atau terlewat tidak dapat dipilih.');
                }
            }
        }

        try {
            $rincianBaru = $this->pricingService->hitungRincianSlots($lapangan, $normalizedSlots);
        } catch (InvalidArgumentException $e) {
            throw new DomainException($e->getMessage(), 0, $e);
        }

        if (abs($rincianBaru['total_biaya'] - (float) $booking->total_biaya) >= 0.01) {
            throw new DomainException('Perubahan jadwal hanya berlaku untuk durasi dan total tarif yang sama. Untuk pindah ke zona tarif berbeda, silakan ajukan refund sebelum H-2 lalu buat booking baru.');
        }

        $tanggalString = $targetDate->toDateString();
        $oldDate = $oldDetails->first()->tanggal_main->toDateString();
        $oldHours = $oldDetails->map(fn (DetailBooking $d) => (int) substr((string) $d->jam_mulai, 0, 2))->sort()->values()->all();

        if ($tanggalString === $oldDate && $normalizedSlots === $oldHours) {
            throw new DomainException('Pilih tanggal atau slot jam yang berbeda dari jadwal saat ini.');
        }

        $rescheduled = DB::transaction(function () use ($booking, $lapangan, $tanggalString, $rincianBaru): Booking {
            // Konsistensi urutan kunci: kunci baris Lapangan terlebih dulu (sama seperti createBooking), lalu Booking.
            $lockedLapangan = Lapangan::query()->whereKey($lapangan->id)->lockForUpdate()->firstOrFail();
            $lockedBooking = Booking::query()
                ->with(['detailBookings.lapangan', 'refund'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            if (! $lockedLapangan->status_aktif) {
                throw new DomainException('Lapangan sedang dalam perawatan dan tidak menerima perubahan jadwal.');
            }

            $check = $this->canReschedule($lockedBooking);
            if (! $check['allowed']) {
                throw new DomainException($check['reason'] ?? 'Booking ini tidak dapat diubah jadwalnya.');
            }

            foreach ($rincianBaru['items'] as $item) {
                if ($this->isBentrok($lockedLapangan->id, $tanggalString, $item['jam_mulai'], $item['jam_selesai'], $lockedBooking->id)) {
                    $label = substr($item['jam_mulai'], 0, 5) . '–' . substr($item['jam_selesai'], 0, 5);
                    throw new DomainException("Slot {$label} pada {$tanggalString} sudah dipesan orang lain. Silakan pilih jam lain.");
                }
            }

            $oldSummary = $this->formatScheduleSummary($lockedBooking);

            $lockedBooking->detailBookings()->delete();

            foreach ($rincianBaru['items'] as $item) {
                DetailBooking::create([
                    'booking_id' => $lockedBooking->id,
                    'lapangan_id' => $lockedLapangan->id,
                    'tanggal_main' => $tanggalString,
                    'jam_mulai' => $item['jam_mulai'],
                    'jam_selesai' => $item['jam_selesai'],
                    'durasi_jam' => $item['durasi_jam'],
                    'subtotal' => $item['subtotal'],
                ]);
            }

            $lockedBooking->update([
                'reschedule_count' => (int) $lockedBooking->reschedule_count + 1,
                'rescheduled_at' => now(),
                'jadwal_sebelumnya' => $oldSummary,
            ]);

            return $lockedBooking->fresh(['member', 'promo', 'detailBookings.lapangan.kategori', 'pembayaran.metode', 'refund', 'ulasan']);
        });

        $this->bookingMailService->sendBookingRescheduled($rescheduled, (string) ($rescheduled->jadwal_sebelumnya ?? '—'));

        return $rescheduled;
    }

    /**
     * Menyusun ringkasan jadwal (tanggal & daftar jam) untuk disimpan sebagai riwayat jadwal sebelumnya.
     */
    private function formatScheduleSummary(Booking $booking): string
    {
        $details = $booking->detailBookings->sortBy('jam_mulai')->values();
        $first = $details->first();
        if (! $first) {
            return '—';
        }

        $tanggal = $first->tanggal_main->locale('id')->translatedFormat('d M Y');
        $slots = $details
            ->map(fn (DetailBooking $d) => substr((string) $d->jam_mulai, 0, 5) . '–' . substr((string) $d->jam_selesai, 0, 5))
            ->implode(', ');

        return "{$tanggal} · {$slots} WIB";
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
