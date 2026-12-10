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

/**
 * Menangani seluruh halaman publik LapangIn (beranda, katalog, detail lapangan, cek slot, lacak).
 * Method-method di sini dipanggil langsung dari grup rute publik di routes/web.php.
 */
class HomeController extends Controller
{
    /**
     * Halaman Beranda — dipanggil oleh Route::get('/', [HomeController::class, 'index']).
     * Nama 'index' adalah nama method di sini; tampilan HTML-nya ditentukan di baris return view('home', ...)
     * yang otomatis merujuk ke file resources/views/home.blade.php.
     */
    public function index(SlotAvailabilityService $slots, BookingService $bookingService): View
    {
        // Sinkronkan dulu booking lewat batas bayar 60 menit agar slot yang tampil akurat
        $bookingService->expireOverdueBookings();

        $kategori = KategoriOlahraga::query()->orderBy('nama_kategori')->get();
        $lapangan = Lapangan::query()
            ->with('kategori') // eager load relasi kategori supaya hemat query (hindari N+1)
            ->withAvg('ulasan', 'rating')
            ->withCount('ulasan')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lapangan')
            ->get();

        // Ambil 1 lapangan aktif pertama untuk widget pratinjau jadwal hari ini di beranda
        $featured = $lapangan->firstWhere('status_aktif', true) ?? $lapangan->first();
        $days = $slots->upcomingDays(7);
        $todayDate = $days[0]['date'];

        $featuredBooked = $featured
            ? ($slots->bookedHoursForDates($featured->id, [$todayDate])[$todayDate] ?? [])
            : [];

        // Kirim data ke resources/views/home.blade.php (dot notation Laravel: 'home' = views/home.blade.php)
        return view('home', [
            'kategori' => $kategori,
            'lapangan' => $lapangan,
            'days' => $days,
            'featured' => $featured,
            'featuredBooked' => $featuredBooked,
            'currentHour' => (int) now()->format('G'),
        ]);
    }

    /**
     * Halaman Katalog Lapangan — dipanggil oleh GET /lapangan -> resources/views/lapangan/index.blade.php.
     */
    public function catalog(Request $request): View
    {
        $kategori = KategoriOlahraga::query()->orderBy('nama_kategori')->get();
        $lapangan = Lapangan::query()
            ->with('kategori')
            ->withAvg('ulasan', 'rating')
            ->withCount('ulasan')
            ->orderByDesc('status_aktif')
            ->orderBy('nama_lapangan')
            ->get();

        // 'lapangan.index' merujuk ke resources/views/lapangan/index.blade.php
        return view('lapangan.index', [
            'kategori' => $kategori,
            'lapangan' => $lapangan,
            'initialKategori' => (string) $request->query('kategori', 'semua'),
            'initialTanggal' => $request->query('tanggal'),
        ]);
    }

    /**
     * Halaman Detail Lapangan & Pilih Slot — dipanggil oleh GET /lapangan/{slug}.
     * Cukup 1 template Blade (resources/views/lapangan/show.blade.php) untuk semua lapangan:
     * parameter $slug dari URL dipakai mengambil baris lapangan yang cocok dari database,
     * lalu datanya dikirim ke view (tidak perlu bikin halaman/if-else terpisah per cabang olahraga).
     */
    public function show(Request $request, string $slug, SlotAvailabilityService $slots, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        // Cari 1 lapangan berdasarkan slug URL; jika tidak ada, otomatis tampilkan 404 Not Found
        $lapangan = Lapangan::query()
            ->with('kategori')
            ->withAvg('ulasan', 'rating')
            ->withCount('ulasan')
            ->where('slug', $slug)
            ->firstOrFail();

        // Muat ulasan publik (hanya nama & avatar member — tidak mengekspos email/telepon)
        $ulasans = $lapangan->ulasan()
            ->with('member:id,nama,foto_profil')
            ->latest('created_at')
            ->get();

        // Siapkan kalender 7 hari ke depan beserta daftar jam yang sudah terpesan di masing-masing tanggal
        $days = $slots->upcomingDays(7);
        $dates = array_column($days, 'date');
        $booked = $slots->bookedHoursForDates($lapangan->id, $dates);

        // Daftar promo aktif untuk referensi hitung estimasi di Alpine.js (validasi akhir tetap di server)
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

        // 'lapangan.show' merujuk ke resources/views/lapangan/show.blade.php
        return view('lapangan.show', [
            'lapangan' => $lapangan,
            'ulasans' => $ulasans,
            'days' => $days,
            'booked' => $booked,
            'promos' => $promos,
            'currentHour' => (int) now()->format('G'),
            'initialDate' => $request->query('tanggal'),
        ]);
    }

    /**
     * Endpoint JSON ketersediaan slot (GET /lapangan/{slug}/slots?tanggal=YYYY-MM-DD).
     * Dipakai front-end untuk menyegarkan daftar jam terpesan secara real-time tanpa reload halaman.
     */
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

    /**
     * Halaman Lacak Booking Publik (GET /lacak?kode=BK-...) -> resources/views/lacak.blade.php.
     * Relasi 'member' sengaja tidak dimuat agar data pribadi pemesan (email/telepon) tidak terekspos ke publik.
     */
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
