<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

class PaymentService
{
    public function __construct(
        private readonly PricingService $pricingService,
        private readonly BookingService $bookingService,
    ) {}

    /**
     * Mengunggah bukti pembayaran DP 50% atau Lunas dari member.
     */
    public function submitPayment(
        Booking $booking,
        User $member,
        int $metodeId,
        string $jenisBayar,
        UploadedFile $buktiFile
    ): Pembayaran {
        $this->bookingService->expireOverdueBookings();
        $booking->refresh();

        if ((int) $booking->member_id !== (int) $member->id) {
            throw new DomainException('Anda tidak berhak mengunggah pembayaran untuk booking ini.');
        }

        if (! in_array($booking->status_booking, ['menunggu_bayar', 'ditolak'], true)) {
            throw new DomainException('Booking ini tidak lagi dalam status menunggu pembayaran.');
        }

        if ($booking->status_booking === 'menunggu_bayar' && $booking->batas_bayar && $booking->batas_bayar->isPast()) {
            throw new DomainException('Batas waktu pembayaran sudah berakhir.');
        }

        $metode = MetodePembayaran::query()
            ->where('id', $metodeId)
            ->where('status_aktif', true)
            ->first();

        if (! $metode) {
            throw new DomainException('Metode pembayaran tidak tersedia atau sedang dinonaktifkan.');
        }

        try {
            $jumlahBayar = $this->pricingService->hitungJumlahBayar((float) $booking->total_bayar, $jenisBayar);
        } catch (InvalidArgumentException $e) {
            throw new DomainException($e->getMessage(), 0, $e);
        }

        $newPath = $buktiFile->store('bukti-transfer', 'public');
        $oldPathToDelete = null;

        try {
            $pembayaran = DB::transaction(function () use ($booking, $metode, $jenisBayar, $jumlahBayar, $newPath, &$oldPathToDelete): Pembayaran {
                $lockedBooking = Booking::query()
                    ->with(['detailBookings', 'pembayaran'])
                    ->whereKey($booking->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (! in_array($lockedBooking->status_booking, ['menunggu_bayar', 'ditolak'], true)) {
                    throw new DomainException('Status booking berubah dan tidak lagi menerima bukti transfer.');
                }

                if ($lockedBooking->status_booking === 'ditolak') {
                    foreach ($lockedBooking->detailBookings as $detail) {
                        if ($this->bookingService->isBentrok(
                            $detail->lapangan_id,
                            $detail->tanggal_main->toDateString(),
                            $detail->jam_mulai,
                            $detail->jam_selesai,
                            $lockedBooking->id
                        )) {
                            throw new DomainException('Slot jadwal pada booking ini sudah diambil pemesan lain. Silakan buat booking baru.');
                        }
                    }
                }

                $existing = $lockedBooking->pembayaran;
                if ($existing && $existing->bukti_transfer && $existing->bukti_transfer !== $newPath) {
                    $oldPathToDelete = $existing->bukti_transfer;
                }

                $record = Pembayaran::query()->updateOrCreate(
                    ['booking_id' => $lockedBooking->id],
                    [
                        'metode_id' => $metode->id,
                        'admin_id' => null,
                        'jenis_bayar' => $jenisBayar,
                        'jumlah_bayar' => $jumlahBayar,
                        'bukti_transfer' => $newPath,
                        'tanggal_bayar' => now(),
                        'status_verifikasi' => 'menunggu',
                        'catatan_admin' => null,
                    ]
                );

                $lockedBooking->update(['status_booking' => 'menunggu_verifikasi']);

                return $record->fresh(['booking', 'metode']);
            });
        } catch (Throwable $e) {
            Storage::disk('public')->delete($newPath);
            throw $e;
        }

        if ($oldPathToDelete) {
            Storage::disk('public')->delete($oldPathToDelete);
        }

        return $pembayaran;
    }

    /**
     * Memverifikasi bukti pembayaran oleh admin ('diterima' atau 'ditolak').
     */
    public function verifyPayment(
        Pembayaran $pembayaran,
        User $admin,
        string $keputusan,
        ?string $catatanAdmin = null
    ): Pembayaran {
        if (! $admin->isAdmin()) {
            throw new DomainException('Hanya admin yang berhak memverifikasi pembayaran.');
        }

        if (! in_array($keputusan, ['diterima', 'ditolak'], true)) {
            throw new InvalidArgumentException("Keputusan verifikasi '{$keputusan}' tidak valid.");
        }

        $catatan = trim((string) $catatanAdmin);
        if ($keputusan === 'ditolak' && $catatan === '') {
            throw new DomainException('Catatan penolakan wajib diisi agar member memahami alasannya.');
        }

        return DB::transaction(function () use ($pembayaran, $admin, $keputusan, $catatan): Pembayaran {
            $locked = Pembayaran::query()
                ->with('booking')
                ->whereKey($pembayaran->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($locked->status_verifikasi !== 'menunggu') {
                throw new DomainException('Pembayaran ini sudah diproses sebelumnya.');
            }

            $locked->update([
                'admin_id' => $admin->id,
                'status_verifikasi' => $keputusan,
                'catatan_admin' => $catatan !== '' ? $catatan : null,
            ]);

            $locked->booking->update([
                'status_booking' => $keputusan === 'diterima' ? 'terkonfirmasi' : 'ditolak',
            ]);

            return $locked->fresh(['booking.member', 'booking.detailBookings.lapangan', 'metode', 'admin']);
        });
    }
}
