<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\BookingService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Yajra\DataTables\Facades\DataTables;

/**
 * Mengelola daftar seluruh transaksi booking di panel Admin (dengan Yajra DataTables server-side)
 * serta aksi menandai selesai atau membatalkan booking bermasalah.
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
     * Halaman kerangka tabel booking admin (GET /admin/booking -> resources/views/admin/booking/index.blade.php).
     * Baris datanya dimuat terpisah via AJAX dari method data().
     */
    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $status = (string) $request->query('status', 'semua');
        if (! in_array($status, self::STATUS_FILTER, true)) {
            $status = 'semua';
        }

        $counts = Booking::query()
            ->selectRaw('status_booking, COUNT(*) as total')
            ->groupBy('status_booking')
            ->pluck('total', 'status_booking')
            ->all();

        return view('admin.booking.index', [
            'initialStatus' => $status,
            'counts' => $counts,
        ]);
    }

    /**
     * Endpoint JSON untuk Yajra DataTables server-side (GET /admin/booking/data).
     * Mendukung filter tab status, pencarian kode/member/lapangan, serta flag tombol aksi per baris.
     */
    public function data(Request $request, BookingService $bookingService): JsonResponse
    {
        $bookingService->expireOverdueBookings();

        $status = (string) $request->query('status', 'semua');
        $searchValue = trim((string) data_get($request->input('search'), 'value', $request->query('q', '')));

        $query = Booking::query()
            ->with(['member', 'detailBookings.lapangan', 'pembayaran.metode'])
            ->when(
                $status !== 'semua' && in_array($status, self::STATUS_FILTER, true),
                fn ($q) => $q->where('status_booking', $status)
            )
            ->when($searchValue !== '', function ($q) use ($searchValue) {
                $q->where(function ($sub) use ($searchValue) {
                    $sub->where('kode_booking', 'like', "%{$searchValue}%")
                        ->orWhereHas('member', fn ($m) => $m->where('nama', 'like', "%{$searchValue}%"))
                        ->orWhereHas('detailBookings.lapangan', fn ($l) => $l->where('nama_lapangan', 'like', "%{$searchValue}%"));
                });
            })
            ->select('booking.*')
            ->latest('booking.id');

        return DataTables::eloquent($query)
            ->addColumn('member_nama', fn (Booking $b) => $b->member?->nama ?? '—')
            ->addColumn('member_telp', fn (Booking $b) => $b->member?->no_telp ?? '—')
            ->addColumn('lapangan_nama', fn (Booking $b) => $b->detailBookings->first()?->lapangan?->nama_lapangan ?? '—')
            ->addColumn('jadwal_ringkas', function (Booking $b): string {
                $first = $b->detailBookings->first();
                if (! $first) {
                    return '—';
                }

                $tanggal = $first->tanggal_main->translatedFormat('d M Y');
                $jamAwal = substr((string) $first->jam_mulai, 0, 5);
                $last = $b->detailBookings->sortBy('jam_mulai')->last();
                $jamAkhir = substr((string) ($last?->jam_selesai ?? $first->jam_selesai), 0, 5);

                return "{$tanggal} · {$jamAwal}–{$jamAkhir} ({$b->detailBookings->count()} jam)";
            })
            ->addColumn('pembayaran_ringkas', function (Booking $b): string {
                if (! $b->pembayaran) {
                    return 'Belum bayar';
                }

                $jenis = $b->pembayaran->jenis_bayar === 'dp' ? 'DP 50%' : 'Lunas';

                return "{$jenis} · " . ($b->pembayaran->metode?->nama_metode ?? 'Transfer');
            })
            ->addColumn('total_bayar_num', fn (Booking $b) => (float) $b->total_bayar)
            ->addColumn('tanggal_booking_fmt', fn (Booking $b) => $b->tanggal_booking?->translatedFormat('d M Y') ?? '—')
            ->addColumn('can_complete', fn (Booking $b) => $b->status_booking === 'terkonfirmasi')
            ->addColumn('complete_url', fn (Booking $b) => route('admin.booking.complete', $b))
            ->addColumn('can_cancel', fn (Booking $b) => in_array($b->status_booking, ['menunggu_bayar', 'menunggu_verifikasi', 'terkonfirmasi', 'ditolak'], true))
            ->addColumn('cancel_url', fn (Booking $b) => route('admin.booking.cancel', $b))
            ->toJson();
    }

    /**
     * Menandai booking terkonfirmasi menjadi 'selesai' setelah jadwal bermain rampung (PATCH /admin/booking/{booking}/selesai).
     */
    public function complete(Booking $booking, BookingService $bookingService): RedirectResponse
    {
        try {
            $bookingService->markAsCompleted($booking);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->kode_booking} ditandai selesai dan notifikasi email dikirim ke member.");
    }

    /**
     * Membatalkan booking oleh admin dan membuka kembali slot serta kuota promo (PATCH /admin/booking/{booking}/batal).
     */
    public function cancel(Booking $booking, BookingService $bookingService): RedirectResponse
    {
        try {
            $bookingService->cancelByAdmin($booking);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Booking {$booking->kode_booking} dibatalkan dan slot telah dibuka kembali.");
    }
}
