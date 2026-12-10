<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\RefundService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mengelola pengajuan pengembalian dana (refund) dari sisi Member (minimal sebelum H-2).
 */
class RefundController extends Controller
{
    public function store(Request $request, string $kodeBooking, RefundService $refundService): RedirectResponse
    {
        $booking = Booking::query()
            ->with(['detailBookings', 'pembayaran', 'refund'])
            ->where('kode_booking', $kodeBooking)
            ->firstOrFail();

        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'bank_tujuan' => ['required', 'string', 'max:80'],
            'nomor_rekening' => ['required', 'string', 'max:60'],
            'atas_nama' => ['required', 'string', 'max:100'],
            'alasan' => ['required', 'string', 'min:5', 'max:500'],
        ], [
            'bank_tujuan.required' => 'Nama bank atau e-wallet tujuan wajib diisi.',
            'nomor_rekening.required' => 'Nomor rekening atau nomor e-wallet wajib diisi.',
            'atas_nama.required' => 'Nama pemilik rekening wajib diisi.',
            'alasan.required' => 'Alasan pengajuan refund wajib diisi.',
            'alasan.min' => 'Alasan pengajuan refund minimal 5 karakter.',
        ]);

        try {
            $refundService->requestRefund(
                $booking,
                $request->user(),
                $validated['bank_tujuan'],
                $validated['nomor_rekening'],
                $validated['atas_nama'],
                $validated['alasan']
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->withInput()
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('member.booking.show', $booking->kode_booking)
            ->with('success', "Pengajuan refund untuk {$booking->kode_booking} berhasil dikirim dan menunggu peninjauan admin.");
    }
}
