<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Refund;
use App\Services\BookingService;
use App\Services\RefundService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Antrean peninjauan dan pemrosesan pengajuan refund member di panel Admin.
 */
class RefundController extends Controller
{
    private const STATUS_FILTER = ['menunggu', 'disetujui', 'ditolak', 'semua'];

    public function index(Request $request, BookingService $bookingService): View
    {
        $bookingService->expireOverdueBookings();

        $status = (string) $request->query('status', 'menunggu');
        if (! in_array($status, self::STATUS_FILTER, true)) {
            $status = 'menunggu';
        }

        $q = trim((string) $request->query('q', ''));

        $refunds = Refund::query()
            ->with(['booking.detailBookings.lapangan', 'booking.pembayaran.metode', 'member', 'admin'])
            ->when($status !== 'semua', fn ($query) => $query->where('status_refund', $status))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('nomor_rekening', 'like', "%{$q}%")
                        ->orWhere('bank_tujuan', 'like', "%{$q}%")
                        ->orWhere('atas_nama', 'like', "%{$q}%")
                        ->orWhereHas('booking', fn ($b) => $b->where('kode_booking', 'like', "%{$q}%"))
                        ->orWhereHas('member', fn ($m) => $m->where('nama', 'like', "%{$q}%"));
                });
            })
            ->latest('created_at')
            ->paginate(12)
            ->withQueryString();

        $counts = Refund::query()
            ->selectRaw('status_refund, COUNT(*) as total')
            ->groupBy('status_refund')
            ->pluck('total', 'status_refund')
            ->all();

        return view('admin.refund.index', [
            'refunds' => $refunds,
            'status' => $status,
            'q' => $q,
            'counts' => $counts,
        ]);
    }

    public function process(Request $request, Refund $refund, RefundService $refundService): RedirectResponse
    {
        $validated = $request->validate([
            'keputusan' => ['required', 'in:disetujui,ditolak'],
            'catatan_admin' => ['nullable', 'string', 'max:500', 'required_if:keputusan,ditolak'],
            'bukti_refund' => ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ], [
            'catatan_admin.required_if' => 'Catatan penolakan refund wajib diisi agar member memahami alasannya.',
            'bukti_refund.mimes' => 'Bukti transfer refund harus berformat JPG, PNG, atau PDF.',
            'bukti_refund.max' => 'Ukuran file bukti refund maksimal 2 MB.',
        ]);

        try {
            $refundService->processRefund(
                $refund,
                $request->user(),
                $validated['keputusan'],
                $validated['catatan_admin'] ?? null,
                $request->file('bukti_refund')
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        $kode = $refund->booking?->kode_booking ?? "#{$refund->booking_id}";
        $msg = $validated['keputusan'] === 'disetujui'
            ? "Refund booking {$kode} disetujui. Booking dibatalkan dan slot jadwal telah dibuka kembali."
            : "Pengajuan refund booking {$kode} ditolak. Jadwal booking tetap aktif.";

        return back()->with('success', $msg);
    }
}
