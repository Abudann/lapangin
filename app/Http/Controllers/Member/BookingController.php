<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Services\PromoService;
use App\Services\RefundService;
use App\Services\SlotAvailabilityService;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use InvalidArgumentException;

/**
 * Mengelola seluruh alur booking sisi Member: riwayat, preview promo AJAX, simpan booking,
 * detail transaksi, pembatalan, dan unduh bukti booking PDF.
 */
class BookingController extends Controller
{
    private const STATUS_FILTER = [
        'semua',
        'menunggu_bayar',
        'menunggu_verifikasi',
        'terkonfirmasi',
        'selesai',
        'ditolak',
        'dibatalkan',
        'kedaluwarsa',
    ];

    /**
     * Halaman Riwayat Booking Saya (GET /booking -> resources/views/member/booking/index.blade.php).
     */
    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $status = (string) $request->query('status', 'semua');
        if (! in_array($status, self::STATUS_FILTER, true)) {
            $status = 'semua';
        }

        // Ambil hanya booking milik user yang login, di-filter status jika dipilih
        $bookings = Booking::query()
            ->with(['detailBookings.lapangan.kategori', 'pembayaran.metode', 'promo', 'refund', 'ulasan'])
            ->where('member_id', $request->user()->id)
            ->when($status !== 'semua', fn ($q) => $q->where('status_booking', $status))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Hitung jumlah booking per status untuk badge pada tab filter
        $counts = Booking::query()
            ->where('member_id', $request->user()->id)
            ->selectRaw('status_booking, COUNT(*) as total')
            ->groupBy('status_booking')
            ->pluck('total', 'status_booking')
            ->all();

        return view('member.booking.index', [
            'bookings' => $bookings,
            'status' => $status,
            'counts' => $counts,
        ]);
    }

    /**
     * Endpoint AJAX validasi kode promo sebelum checkout (POST /booking/preview-promo).
     * Perhitungan tarif & potongan didelegasikan ke PricingService dan PromoService.
     */
    public function previewPromo(Request $request, PricingService $pricingService, PromoService $promoService): JsonResponse
    {
        $validated = $request->validate([
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'slots' => ['required'],
            'kode_promo' => ['nullable', 'string', 'max:50'],
        ]);

        $slotInts = $this->parseSlots($validated['slots']);
        if ($slotInts === []) {
            return response()->json([
                'valid' => false,
                'message' => 'Pilih minimal satu slot jam terlebih dahulu.',
                'total_biaya' => 0,
                'potongan' => 0,
                'total_bayar' => 0,
            ], 422);
        }

        $lapangan = Lapangan::query()->findOrFail($validated['lapangan_id']);

        try {
            $rincian = $pricingService->hitungRincianSlots($lapangan, $slotInts);
        } catch (InvalidArgumentException $e) {
            return response()->json([
                'valid' => false,
                'message' => $e->getMessage(),
                'total_biaya' => 0,
                'potongan' => 0,
                'total_bayar' => 0,
            ], 422);
        }

        $result = $promoService->validasiPromo($validated['kode_promo'] ?? null, $rincian['total_biaya']);

        return response()->json([
            'valid' => $result['valid'],
            'message' => $result['message'],
            'total_biaya' => $rincian['total_biaya'],
            'potongan' => $result['potongan'],
            'total_bayar' => $result['total_bayar'],
            'promo' => $result['promo'] ? [
                'code' => $result['promo']->kode_promo,
                'persen' => (int) $result['promo']->persen_diskon,
                'min' => (float) $result['promo']->min_transaksi,
            ] : null,
        ]);
    }

    /**
     * Menyimpan transaksi booking baru (POST /booking).
     * Logika anti-bentrok, kunci baris DB, dan potong kuota promo sepenuhnya dikerjakan BookingService.
     */
    public function store(Request $request, BookingService $bookingService): RedirectResponse
    {
        $validated = $request->validate([
            'lapangan_id' => ['required', 'integer', 'exists:lapangan,id'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'slots' => ['required'],
            'kode_promo' => ['nullable', 'string', 'max:50'],
        ]);

        $lapangan = Lapangan::query()->findOrFail($validated['lapangan_id']);
        $slotInts = $this->parseSlots($validated['slots']);

        if ($slotInts === []) {
            return redirect()
                ->route('lapangan.show', ['slug' => $lapangan->slug, 'tanggal' => $validated['tanggal']])
                ->with('error', 'Pilih minimal satu slot jam terlebih dahulu.');
        }

        try {
            $booking = $bookingService->createBooking(
                $request->user(),
                $lapangan,
                $validated['tanggal'],
                $slotInts,
                $validated['kode_promo'] ?? null
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('lapangan.show', ['slug' => $lapangan->slug, 'tanggal' => $validated['tanggal']])
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('member.booking.show', $booking->kode_booking)
            ->with('success', "Booking {$booking->kode_booking} berhasil dibuat. Segera unggah bukti transfer sebelum batas bayar berakhir.");
    }

    /**
     * Halaman Detail Booking & Form Upload Bukti Transfer / Refund / Reschedule / Ulasan (GET /booking/{kodeBooking}).
     */
    public function show(
        Request $request,
        string $kodeBooking,
        BookingService $bookingService,
        RefundService $refundService
    ): View {
        $bookingService->expireOverdueBookings();

        $booking = Booking::query()
            ->with([
                'member',
                'promo',
                'detailBookings.lapangan.kategori',
                'pembayaran.metode',
                'pembayaran.admin',
                'refund.admin',
                'ulasan',
            ])
            ->where('kode_booking', $kodeBooking)
            ->firstOrFail();

        // Cegah IDOR: member hanya boleh membuka booking miliknya sendiri
        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        $metodes = MetodePembayaran::query()
            ->where('status_aktif', true)
            ->orderBy('nama_metode')
            ->get();

        return view('member.booking.show', [
            'booking' => $booking,
            'metodes' => $metodes,
            'daysUntilPlay' => $bookingService->daysUntilPlay($booking),
            'rescheduleCheck' => $bookingService->canReschedule($booking),
            'refundCheck' => $refundService->canRequestRefund($booking),
        ]);
    }

    /**
     * Halaman Pilih Jadwal Baru untuk Reschedule (GET /booking/{kodeBooking}/reschedule).
     */
    public function rescheduleForm(
        Request $request,
        string $kodeBooking,
        BookingService $bookingService,
        SlotAvailabilityService $slots
    ): View|RedirectResponse {
        $bookingService->expireOverdueBookings();

        $booking = Booking::query()
            ->with(['detailBookings.lapangan.kategori', 'refund', 'pembayaran'])
            ->where('kode_booking', $kodeBooking)
            ->firstOrFail();

        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        $check = $bookingService->canReschedule($booking);
        if (! $check['allowed']) {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->with('error', $check['reason'] ?? 'Booking ini tidak dapat diubah jadwalnya.');
        }

        $details = $booking->detailBookings->sortBy('jam_mulai')->values();
        $lapangan = $details->first()->lapangan;
        $days = $slots->upcomingDays(BookingService::RESCHEDULE_HORIZON_DAYS);
        $dates = array_column($days, 'date');
        $booked = $slots->bookedHoursForDates($lapangan->id, $dates, $booking->id);

        $currentDate = $details->first()->tanggal_main->toDateString();
        $currentHours = $details->map(fn ($d) => (int) substr((string) $d->jam_mulai, 0, 2))->sort()->values()->all();

        return view('member.booking.reschedule', [
            'booking' => $booking,
            'lapangan' => $lapangan,
            'days' => $days,
            'booked' => $booked,
            'currentDate' => $currentDate,
            'currentHours' => $currentHours,
            'requiredSlotCount' => $details->count(),
            'requiredTotalBiaya' => (float) $booking->total_biaya,
            'currentHour' => (int) now()->format('G'),
        ]);
    }

    /**
     * Menyimpan perubahan jadwal booking secara atomik (POST /booking/{kodeBooking}/reschedule).
     */
    public function reschedule(Request $request, string $kodeBooking, BookingService $bookingService): RedirectResponse
    {
        $booking = Booking::query()
            ->with(['detailBookings.lapangan', 'refund'])
            ->where('kode_booking', $kodeBooking)
            ->firstOrFail();

        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'slots' => ['required'],
        ], [
            'tanggal.required' => 'Pilih tanggal bermain baru terlebih dahulu.',
            'slots.required' => 'Pilih slot jam baru terlebih dahulu.',
        ]);

        $slotInts = $this->parseSlots($validated['slots']);
        if ($slotInts === []) {
            return redirect()
                ->route('member.booking.reschedule.form', $booking->kode_booking)
                ->with('error', 'Pilih slot jam baru terlebih dahulu.');
        }

        try {
            $bookingService->rescheduleBooking(
                $booking,
                $request->user(),
                $validated['tanggal'],
                $slotInts
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('member.booking.reschedule.form', $booking->kode_booking)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('member.booking.show', $booking->kode_booking)
            ->with('success', "Jadwal booking {$booking->kode_booking} berhasil diperbarui.");
    }

    /**
     * Membatalkan booking milik sendiri sebelum pembayaran diterima (POST /booking/{kodeBooking}/batal).
     */
    public function cancel(Request $request, string $kodeBooking, BookingService $bookingService): RedirectResponse
    {
        $booking = Booking::query()->where('kode_booking', $kodeBooking)->firstOrFail();

        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        try {
            $bookingService->cancelByMember($booking, $request->user());
        } catch (DomainException $e) {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('member.booking.show', $booking->kode_booking)
            ->with('success', "Booking {$booking->kode_booking} berhasil dibatalkan.");
    }

    /**
     * Mengunduh Bukti Booking PDF via DomPDF (GET /booking/{kodeBooking}/pdf).
     * Dilindungi 2 lapis 403: harus pemilik booking AND status sudah 'terkonfirmasi' atau 'selesai'.
     */
    public function pdf(Request $request, string $kodeBooking, BookingService $bookingService): Response
    {
        $bookingService->expireOverdueBookings();

        $booking = Booking::query()
            ->with(['member', 'promo', 'detailBookings.lapangan.kategori', 'pembayaran.metode', 'pembayaran.admin'])
            ->where('kode_booking', $kodeBooking)
            ->firstOrFail();

        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);
        abort_if(
            ! in_array($booking->status_booking, ['terkonfirmasi', 'selesai'], true),
            403,
            'Bukti booking PDF hanya tersedia setelah pembayaran dikonfirmasi admin.'
        );

        $pdf = Pdf::loadView('pdf.bukti-booking', [
            'booking' => $booking,
        ])->setPaper('a4', 'portrait');

        return $pdf->download("Bukti-Booking-{$booking->kode_booking}.pdf");
    }

    /**
     * Menormalkan input slot dari form/AJAX (baik string koma "18,19" maupun array) menjadi array integer terurut.
     *
     * @return array<int, int>
     */
    private function parseSlots(mixed $raw): array
    {
        if (is_string($raw)) {
            $items = explode(',', $raw);
        } elseif (is_array($raw)) {
            $items = $raw;
        } else {
            return [];
        }

        $slots = [];
        foreach ($items as $item) {
            $trimmed = trim((string) $item);
            if ($trimmed !== '' && is_numeric($trimmed)) {
                $slots[] = (int) $trimmed;
            }
        }

        $slots = array_values(array_unique($slots));
        sort($slots);

        return $slots;
    }
}
