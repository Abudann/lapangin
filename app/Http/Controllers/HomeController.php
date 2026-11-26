<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\Promo;
use App\Services\BookingService;
use App\Services\SlotAvailabilityService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(SlotAvailabilityService $slots, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $kategori = KategoriOlahraga::query()->orderBy('nama_kategori')->get();
        $lapangan = Lapangan::query()
            ->with('kategori')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lapangan')
            ->get();

        $featured = $lapangan->firstWhere('status_aktif', true) ?? $lapangan->first();
        $days = $slots->upcomingDays(7);
        $todayDate = $days[0]['date'];

        $featuredBooked = $featured
            ? ($slots->bookedHoursForDates($featured->id, [$todayDate])[$todayDate] ?? [])
            : [];

        return view('home', [
            'kategori' => $kategori,
            'lapangan' => $lapangan,
            'days' => $days,
            'featured' => $featured,
            'featuredBooked' => $featuredBooked,
            'currentHour' => (int) now()->format('G'),
        ]);
    }

    public function catalog(Request $request): View
    {
        $kategori = KategoriOlahraga::query()->orderBy('nama_kategori')->get();
        $lapangan = Lapangan::query()
            ->with('kategori')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lapangan')
            ->get();

        return view('lapangan.index', [
            'kategori' => $kategori,
            'lapangan' => $lapangan,
            'initialKategori' => (string) $request->query('kategori', 'semua'),
            'initialTanggal' => $request->query('tanggal'),
        ]);
    }

    public function show(Request $request, string $slug, SlotAvailabilityService $slots, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $lapangan = Lapangan::query()
            ->with('kategori')
            ->where('slug', $slug)
            ->firstOrFail();

        $days = $slots->upcomingDays(7);
        $dates = array_column($days, 'date');
        $booked = $slots->bookedHoursForDates($lapangan->id, $dates);

        $promos = Promo::query()
            ->where('status_aktif', true)
            ->where('kuota', '>', 0)
            ->whereDate('berlaku_sampai', '>=', now()->toDateString())
            ->get()
            ->mapWithKeys(fn (Promo $promo) => [
                $promo->kode_promo => [
                    'persen' => (int) $promo->persen_diskon,
                    'min' => (float) $promo->min_transaksi,
                ],
            ])
            ->all();

        return view('lapangan.show', [
            'lapangan' => $lapangan,
            'days' => $days,
            'booked' => $booked,
            'promos' => $promos,
            'currentHour' => (int) now()->format('G'),
            'initialDate' => $request->query('tanggal'),
        ]);
    }

    public function slots(Request $request, string $slug, SlotAvailabilityService $slots, BookingService $bookingService): JsonResponse
    {
        $bookingService->expireOverdueBookings();

        $lapangan = Lapangan::query()->where('slug', $slug)->firstOrFail();

        $validated = $request->validate([
            'tanggal' => ['nullable', 'date_format:Y-m-d'],
        ]);

        $tanggal = $validated['tanggal'] ?? now()->toDateString();
        $bookedByDate = $slots->bookedHoursForDates($lapangan->id, [$tanggal]);

        return response()->json([
            'lapangan_id' => $lapangan->id,
            'tanggal' => $tanggal,
            'booked_hours' => $bookedByDate[$tanggal] ?? [],
            'open_hour' => SlotAvailabilityService::OPEN_HOUR,
            'close_hour' => SlotAvailabilityService::CLOSE_HOUR,
            'night_from' => SlotAvailabilityService::NIGHT_FROM,
        ]);
    }

    public function track(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $kode = strtoupper(trim((string) $request->query('kode', '')));
        $booking = null;

        if ($kode !== '') {
            $booking = Booking::query()
                ->with(['promo', 'detailBookings.lapangan.kategori', 'pembayaran.metode'])
                ->whereRaw('UPPER(kode_booking) = ?', [$kode])
                ->first();
        }

        return view('lacak', [
            'kode' => $kode,
            'booking' => $booking,
        ]);
    }
}
