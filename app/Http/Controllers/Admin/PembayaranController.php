<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pembayaran;
use App\Services\BookingService;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Antrean verifikasi bukti transfer di panel Admin (terima / tolak pembayaran member).
 */
class PembayaranController extends Controller
{
    private const STATUS_FILTER = ['menunggu', 'diterima', 'ditolak', 'semua'];

    /**
     * Menampilkan daftar pembayaran dengan tab status (default 'menunggu') dan pencarian kode/member.
     */
    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $status = (string) $request->query('status', 'menunggu');
        if (! in_array($status, self::STATUS_FILTER, true)) {
            $status = 'menunggu';
        }

        $q = trim((string) $request->query('q', ''));

        $pembayarans = Pembayaran::query()
            ->with(['booking.member', 'booking.detailBookings.lapangan', 'metode', 'admin'])
            ->when($status !== 'semua', fn ($query) => $query->where('status_verifikasi', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('booking', function ($bookingQuery) use ($q) {
                    $bookingQuery->where('kode_booking', 'like', "%{$q}%")
                        ->orWhereHas('member', fn ($memberQuery) => $memberQuery->where('nama', 'like', "%{$q}%"));
                });
            })
            ->latest('tanggal_bayar')
            ->paginate(12)
            ->withQueryString();

        $counts = Pembayaran::query()
            ->selectRaw('status_verifikasi, COUNT(*) as total')
            ->groupBy('status_verifikasi')
            ->pluck('total', 'status_verifikasi')
            ->all();

        return view('admin.pembayaran.index', [
            'pembayarans' => $pembayarans,
            'status' => $status,
            'q' => $q,
            'counts' => $counts,
        ]);
    }

    /**
     * Memproses keputusan verifikasi admin ('diterima' atau 'ditolak').
     * Catatan admin wajib diisi saat menolak; update atomik ke pembayaran + booking dikerjakan PaymentService.
     */
    public function verify(Request $request, Pembayaran $pembayaran, PaymentService $paymentService): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:diterima,ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:500', 'required_if:keputusan,ditolak'],
        ], [
            'catatan_admin.required_if' => 'Catatan penolakan wajib diisi agar member memahami alasannya.',
        ]);

        try {
            $paymentService->verifyPayment(
                $pembayaran,
                $request->user(),
                $validated['keputusan'],
                $validated['catatan_admin'] ?? null
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $kode = $pembayaran->booking?->kode_booking ?? "#{$pembayaran->booking_id}";
        $msg = $validated['keputusan'] === 'diterima'
            ? "Pembayaran booking {$kode} diterima dan status menjadi terkonfirmasi."
            : "Pembayaran booking {$kode} ditolak.";

        return back()->with('success', $msg);
    }
}
