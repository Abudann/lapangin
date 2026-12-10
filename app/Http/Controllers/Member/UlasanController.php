<?php

namespace App\Http\Controllers\Member;

use App\Http\Controllers\Controller;
use App\Models\Booking;
use App\Models\Ulasan;
use App\Services\BookingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mengelola pengiriman ulasan & rating bintang 1–5 oleh Member setelah booking berstatus 'selesai'.
 */
class UlasanController extends Controller
{
    public function store(Request $request, string $kodeBooking, BookingService $bookingService): RedirectResponse
    {
        $bookingService->expireOverdueBookings();

        $booking = Booking::query()
            ->with(['detailBookings', 'ulasan'])
            ->where('kode_booking', $kodeBooking)
            ->firstOrFail();

        abort_if((int) $booking->member_id !== (int) $request->user()->id, 403);

        if ($booking->status_booking !== 'selesai') {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->with('error', 'Ulasan hanya dapat dikirim setelah jadwal sewa berstatus selesai.');
        }

        if ($booking->ulasan !== null) {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->with('error', 'Kamu sudah memberikan ulasan untuk booking ini.');
        }

        $lapanganId = $booking->detailBookings->first()?->lapangan_id;
        if (! $lapanganId) {
            return redirect()
                ->route('member.booking.show', $booking->kode_booking)
                ->with('error', 'Data lapangan pada booking tidak ditemukan.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'komentar' => ['nullable', 'string', 'max:500'],
        ], [
            'rating.required' => 'Pilih rating bintang 1 sampai 5 terlebih dahulu.',
            'rating.between' => 'Rating harus antara 1 sampai 5 bintang.',
            'komentar.max' => 'Komentar ulasan maksimal 500 karakter.',
        ]);

        $komentar = trim((string) ($validated['komentar'] ?? ''));

        Ulasan::create([
            'booking_id' => $booking->id,
            'lapangan_id' => $lapanganId,
            'member_id' => $request->user()->id,
            'rating' => (int) $validated['rating'],
            'komentar' => $komentar !== '' ? $komentar : null,
        ]);

        return redirect()
            ->route('member.booking.show', $booking->kode_booking)
            ->with('success', 'Terima kasih! Ulasan dan rating kamu telah ditampilkan di halaman lapangan.');
    }
}
