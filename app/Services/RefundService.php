<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Promo;
use App\Models\Refund;
use App\Models\User;
use DomainException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use Throwable;

/**
 * Mengelola pengajuan pengembalian dana (refund) sebelum H-2 oleh Member
 * dan verifikasi (setujui / tolak + bukti transfer balik opsional) oleh Admin.
 */
class RefundService
{
    public function __construct(
        private readonly BookingService $bookingService,
        private readonly BookingMailService $bookingMailService,
    ) {}

    /**
     * Mengecek apakah sebuah booking memenuhi syarat pengajuan refund sebelum H-2.
     *
     * @return array{allowed: bool, reason: ?string}
     */
    public function canRequestRefund(Booking $booking): array
    {
        if ($booking->status_booking !== 'terkonfirmasi') {
            return [
                'allowed' => false,
                'reason' => 'Refund hanya tersedia untuk booking berstatus terkonfirmasi.',
            ];
        }

        if ($booking->pembayaran?->status_verifikasi !== 'diterima') {
            return [
                'allowed' => false,
                'reason' => 'Pembayaran yang terverifikasi belum tercatat untuk booking ini.',
            ];
        }

        if ($booking->refund?->status_refund === 'menunggu') {
            return [
                'allowed' => false,
                'reason' => 'Pengajuan refund untuk booking ini sedang menunggu peninjauan admin.',
            ];
        }

        if ($booking->refund?->status_refund === 'disetujui') {
            return [
                'allowed' => false,
                'reason' => 'Refund untuk booking ini sudah disetujui sebelumnya.',
            ];
        }

        if (! $this->bookingService->isBeforeHMinus2($booking)) {
            return [
                'allowed' => false,
                'reason' => 'Pengajuan refund sudah ditutup karena jadwal bermain telah memasuki batas H-2.',
            ];
        }

        return ['allowed' => true, 'reason' => null];
    }

    /**
     * Membuat atau memperbarui (jika sebelumnya ditolak) pengajuan refund dari Member.
     * Nominal refund otomatis 100% dari nominal pembayaran yang sudah diterima (DP 50% atau Lunas).
     */
    public function requestRefund(
        Booking $booking,
        User $member,
        string $bankTujuan,
        string $nomorRekening,
        string $atasNama,
        string $alasan
    ): Refund {
        $this->bookingService->expireOverdueBookings();

        if ((int) $booking->member_id !== (int) $member->id) {
            throw new DomainException('Anda tidak berhak mengajukan refund untuk booking ini.');
        }

        $bank = trim($bankTujuan);
        $rekening = trim($nomorRekening);
        $pemilik = trim($atasNama);
        $sebab = trim($alasan);

        if ($bank === '' || $rekening === '' || $pemilik === '' || $sebab === '') {
            throw new DomainException('Lengkapi bank tujuan, nomor rekening, nama pemilik rekening, dan alasan refund.');
        }

        return DB::transaction(function () use ($booking, $member, $bank, $rekening, $pemilik, $sebab): Refund {
            $lockedBooking = Booking::query()
                ->with(['detailBookings', 'pembayaran', 'refund'])
                ->whereKey($booking->id)
                ->lockForUpdate()
                ->firstOrFail();

            $check = $this->canRequestRefund($lockedBooking);
            if (! $check['allowed']) {
                throw new DomainException($check['reason'] ?? 'Booking ini tidak memenuhi syarat refund.');
            }

            $nominalRefund = round((float) $lockedBooking->pembayaran->jumlah_bayar, 2);

            $refund = Refund::query()->updateOrCreate(
                ['booking_id' => $lockedBooking->id],
                [
                    'member_id' => $member->id,
                    'admin_id' => null,
                    'nominal_refund' => $nominalRefund,
                    'bank_tujuan' => $bank,
                    'nomor_rekening' => $rekening,
                    'atas_nama' => $pemilik,
                    'alasan' => $sebab,
                    'status_refund' => 'menunggu',
                    'bukti_refund' => null,
                    'catatan_admin' => null,
                    'processed_at' => null,
                ]
            );

            return $refund->fresh(['booking.detailBookings.lapangan', 'booking.pembayaran', 'member']);
        });
    }

    /**
     * Memproses keputusan refund oleh Admin ('disetujui' atau 'ditolak'):
     * - 'disetujui': status_refund = disetujui, booking otomatis 'dibatalkan' (slot lepas + kuota promo kembali).
     * - 'ditolak': wajib isi catatan_admin, booking tetap 'terkonfirmasi' (member boleh ajukan ulang selama < H-2).
     */
    public function processRefund(
        Refund $refund,
        User $admin,
        string $keputusan,
        ?string $catatanAdmin = null,
        ?UploadedFile $buktiRefund = null
    ): Refund {
        if (! $admin->isAdmin()) {
            throw new DomainException('Hanya admin yang berhak memproses pengajuan refund.');
        }

        if (! in_array($keputusan, ['disetujui', 'ditolak'], true)) {
            throw new InvalidArgumentException("Keputusan refund '{$keputusan}' tidak valid.");
        }

        $catatan = trim((string) $catatanAdmin);
        if ($keputusan === 'ditolak' && $catatan === '') {
            throw new DomainException('Catatan penolakan refund wajib diisi agar member memahami alasannya.');
        }

        $newProofPath = $keputusan === 'disetujui' && $buktiRefund !== null
            ? $buktiRefund->store('bukti-refund', 'public')
            : null;
        $oldProofToDelete = null;

        try {
            $processed = DB::transaction(function () use ($refund, $admin, $keputusan, $catatan, $newProofPath, &$oldProofToDelete): Refund {
                $lockedRefund = Refund::query()
                    ->with('booking')
                    ->whereKey($refund->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($lockedRefund->status_refund !== 'menunggu') {
                    throw new DomainException('Pengajuan refund ini sudah diproses sebelumnya.');
                }

                $lockedBooking = Booking::query()
                    ->whereKey($lockedRefund->booking_id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if ($newProofPath && $lockedRefund->bukti_refund && $lockedRefund->bukti_refund !== $newProofPath) {
                    $oldProofToDelete = $lockedRefund->bukti_refund;
                }

                $lockedRefund->update([
                    'admin_id' => $admin->id,
                    'status_refund' => $keputusan,
                    'catatan_admin' => $catatan !== '' ? $catatan : null,
                    'bukti_refund' => $newProofPath ?? $lockedRefund->bukti_refund,
                    'processed_at' => now(),
                ]);

                if ($keputusan === 'disetujui' && $lockedBooking->status_booking !== 'dibatalkan') {
                    $lockedBooking->update(['status_booking' => 'dibatalkan']);

                    if ($lockedBooking->promo_id) {
                        Promo::query()
                            ->where('id', $lockedBooking->promo_id)
                            ->increment('kuota');
                    }
                }

                return $lockedRefund->fresh(['booking.detailBookings.lapangan', 'booking.pembayaran', 'member', 'admin']);
            });
        } catch (Throwable $e) {
            if ($newProofPath) {
                Storage::disk('public')->delete($newProofPath);
            }
            throw $e;
        }

        if ($oldProofToDelete) {
            Storage::disk('public')->delete($oldProofToDelete);
        }

        if ($processed->booking) {
            $this->bookingMailService->sendRefundProcessed($processed->booking, $processed, $keputusan);
        }

        return $processed;
    }
}
