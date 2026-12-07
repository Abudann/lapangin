<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Menangani unggah bukti pembayaran (DP 50% atau Lunas) oleh member.
 */
class PembayaranController extends Controller
{
    /**
     * Validasi format/ukuran berkas (JPG/PNG/PDF maks 2 MB), cek kepemilikan booking,
     * lalu serahkan penyimpanan file & perubahan status ke PaymentService.
     */
    public function store(Request $request, string $kodeBooking, PaymentService $paymentService): RedirectResponse
    {
        $booking = Booking::query()->where('kode_booking', $kodeBooking)->firstOrFail();

        // Pastikan member tidak bisa mengunggah bukti ke booking orang lain
        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        $validated = $request->validate([
            'metode_id' => ['required', 'integer', 'exists:metode_pembayaran,id'],
            'jenis_bayar' => ['required', 'in:dp,lunas'],
            'bukti_transfer' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:2048'],
        ]);

        try {
            $paymentService->submitPayment(
                $booking,
                $request->user(),
                (int) $validated['metode_id'],
                $validated['jenis_bayar'],
                $request->file('bukti_transfer')
            );
        } catch (DomainException $e) {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('member.booking.show', $booking->kode_booking)
            ->with('success', 'Bukti pembayaran berhasil dikirim dan sedang menunggu verifikasi admin.');
    }
}
