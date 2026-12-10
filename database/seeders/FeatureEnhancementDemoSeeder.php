<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Ulasan;
use App\Models\User;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Seeder idempotent untuk data demo 3 fitur tambahan (Refund H-2, Reschedule H-2, Review & Rating).
 * Aman dijalankan berulang kali di lokal maupun produksi tanpa menghapus data yang sudah ada.
 */
class FeatureEnhancementDemoSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $members = User::query()->where('role', 'member')->orderBy('id')->get();
        $courts = Lapangan::query()->where('status_aktif', true)->orderBy('nama_lapangan')->get();
        $metode = MetodePembayaran::query()->where('status_aktif', true)->orderBy('id')->first();

        if ($members->isEmpty() || $courts->isEmpty() || ! $metode) {
            return;
        }

        $pricing = app(PricingService::class);
        $member1 = $members[0];
        $member2 = $members[1] ?? $member1;

        $courtBadminton1 = $courts->firstWhere('slug', 'badminton-court-1') ?? $courts[0];
        $courtBadminton2 = $courts->firstWhere('slug', 'badminton-court-2') ?? ($courts[1] ?? $courts[0]);
        $courtFutsalA = $courts->firstWhere('slug', 'futsal-arena-a') ?? ($courts[2] ?? $courts[0]);

        // 1. Booking terkonfirmasi berjadwal H+5 (siap langsung didemokan tombol Ajukan Refund & Ubah Jadwal!)
        $this->seedDemoBooking(
            kode: 'BK-DEMO-0006',
            member: $member1,
            admin: $admin,
            court: $courtFutsalA,
            metode: $metode,
            pricing: $pricing,
            tanggalBooking: now()->toDateString(),
            tanggalMain: now()->addDays(5)->toDateString(),
            slots: [18, 19],
            statusBooking: 'terkonfirmasi',
            jenisBayar: 'lunas',
            proofPath: 'bukti-transfer/demo-0006.png',
        );

        // 2. Booking selesai historis untuk mengisi rating awal pada lapangan di Beranda & Katalog
        $done1 = $this->seedDemoBooking(
            kode: 'BK-DEMO-0007',
            member: $member1,
            admin: $admin,
            court: $courtBadminton1,
            metode: $metode,
            pricing: $pricing,
            tanggalBooking: now()->subDays(6)->toDateString(),
            tanggalMain: now()->subDays(5)->toDateString(),
            slots: [19, 20],
            statusBooking: 'selesai',
            jenisBayar: 'lunas',
            proofPath: 'bukti-transfer/demo-0007.png',
        );

        $done2 = $this->seedDemoBooking(
            kode: 'BK-DEMO-0008',
            member: $member2,
            admin: $admin,
            court: $courtBadminton2,
            metode: $metode,
            pricing: $pricing,
            tanggalBooking: now()->subDays(5)->toDateString(),
            tanggalMain: now()->subDays(4)->toDateString(),
            slots: [16, 17],
            statusBooking: 'selesai',
            jenisBayar: 'lunas',
            proofPath: 'bukti-transfer/demo-0008.png',
        );

        // 3. Booking selesai TANPA ulasan milik member1 (siap langsung didemokan form tulis review baru!)
        $this->seedDemoBooking(
            kode: 'BK-DEMO-0009',
            member: $member1,
            admin: $admin,
            court: $courtBadminton1,
            metode: $metode,
            pricing: $pricing,
            tanggalBooking: now()->subDays(4)->toDateString(),
            tanggalMain: now()->subDays(3)->toDateString(),
            slots: [14, 15],
            statusBooking: 'selesai',
            jenisBayar: 'lunas',
            proofPath: 'bukti-transfer/demo-0009.png',
        );

        // 4. Ulasan awal pada booking selesai (BK-DEMO-0001, BK-DEMO-0007, BK-DEMO-0008)
        $existingDemo1 = Booking::query()
            ->with('detailBookings')
            ->where('kode_booking', 'BK-DEMO-0001')
            ->where('status_booking', 'selesai')
            ->first();

        if ($existingDemo1 && $existingDemo1->detailBookings->isNotEmpty()) {
            Ulasan::query()->firstOrCreate(
                ['booking_id' => $existingDemo1->id],
                [
                    'lapangan_id' => $existingDemo1->detailBookings->first()->lapangan_id,
                    'member_id' => $existingDemo1->member_id,
                    'rating' => 5,
                    'komentar' => 'Lapangan bersih, pencahayaan malam terang tidak silau, dan proses masuk cepat tinggal tunjukkan bukti PDF.',
                ]
            );
        }

        Ulasan::query()->firstOrCreate(
            ['booking_id' => $done1->id],
            [
                'lapangan_id' => $courtBadminton1->id,
                'member_id' => $member1->id,
                'rating' => 5,
                'komentar' => 'Karpet lapangan empuk dan tidak licin. Sirkulasi hall nyaman buat main dua jam berturut-turut.',
            ]
        );

        Ulasan::query()->firstOrCreate(
            ['booking_id' => $done2->id],
            [
                'lapangan_id' => $courtBadminton2->id,
                'member_id' => $member2->id,
                'rating' => 4,
                'komentar' => 'Kondisi net dan garis lapangan rapi. Parkir luas, hanya saja ruang tunggu agak ramai saat akhir pekan.',
            ]
        );
    }

    /**
     * @param  array<int, int>  $slots
     */
    private function seedDemoBooking(
        string $kode,
        User $member,
        ?User $admin,
        Lapangan $court,
        MetodePembayaran $metode,
        PricingService $pricing,
        string $tanggalBooking,
        string $tanggalMain,
        array $slots,
        string $statusBooking,
        string $jenisBayar,
        string $proofPath,
    ): Booking {
        $rincian = $pricing->hitungRincianSlots($court, $slots);
        $totalBiaya = $rincian['total_biaya'];

        $booking = Booking::query()->firstOrCreate(
            ['kode_booking' => $kode],
            [
                'member_id' => $member->id,
                'promo_id' => null,
                'tanggal_booking' => $tanggalBooking,
                'total_biaya' => $totalBiaya,
                'potongan_diskon' => 0,
                'total_bayar' => $totalBiaya,
                'status_booking' => $statusBooking,
                'batas_bayar' => now()->addHour(),
            ]
        );

        foreach ($rincian['items'] as $slot) {
            DetailBooking::query()->firstOrCreate(
                [
                    'booking_id' => $booking->id,
                    'lapangan_id' => $court->id,
                    'tanggal_main' => $tanggalMain,
                    'jam_mulai' => $slot['jam_mulai'],
                ],
                [
                    'jam_selesai' => $slot['jam_selesai'],
                    'durasi_jam' => $slot['durasi_jam'],
                    'subtotal' => $slot['subtotal'],
                ]
            );
        }

        $jumlahBayar = $pricing->hitungJumlahBayar($totalBiaya, $jenisBayar);
        $this->ensureProofImage($proofPath, $kode, $metode->nama_metode, 'Rp' . number_format($jumlahBayar, 0, ',', '.'));

        Pembayaran::query()->firstOrCreate(
            ['booking_id' => $booking->id],
            [
                'metode_id' => $metode->id,
                'admin_id' => $admin?->id,
                'jenis_bayar' => $jenisBayar,
                'jumlah_bayar' => $jumlahBayar,
                'bukti_transfer' => $proofPath,
                'tanggal_bayar' => now()->subMinutes(20),
                'status_verifikasi' => 'diterima',
                'catatan_admin' => null,
            ]
        );

        return $booking;
    }

    private function ensureProofImage(string $path, string $kodeBooking, string $metode, string $nominal): void
    {
        if (Storage::disk('public')->exists($path) || ! extension_loaded('gd')) {
            return;
        }

        $width = 640;
        $height = 400;
        $img = imagecreatetruecolor($width, $height);

        $canvas = imagecolorallocate($img, 248, 249, 247);
        $white = imagecolorallocate($img, 255, 255, 255);
        $emerald = imagecolorallocate($img, 15, 118, 110);
        $ink = imagecolorallocate($img, 17, 24, 20);
        $muted = imagecolorallocate($img, 90, 101, 94);
        $border = imagecolorallocate($img, 228, 231, 226);

        imagefill($img, 0, 0, $canvas);
        imagefilledrectangle($img, 36, 32, $width - 36, $height - 32, $white);
        imagerectangle($img, 36, 32, $width - 36, $height - 32, $border);
        imagefilledrectangle($img, 36, 32, $width - 36, 92, $emerald);

        imagestring($img, 5, 60, 54, 'LAPANGIN - BUKTI TRANSFER SIMULASI', $white);
        imagestring($img, 4, 60, 128, 'Kode Booking : ' . $kodeBooking, $ink);
        imagestring($img, 4, 60, 164, 'Metode       : ' . $metode, $ink);
        imagestring($img, 5, 60, 204, 'Nominal      : ' . $nominal, $emerald);
        imagestring($img, 3, 60, 260, 'Status       : Berhasil Ditransfer (Demo Data)', $muted);
        imagestring($img, 2, 60, 320, 'Digenerate otomatis oleh FeatureEnhancementDemoSeeder.', $muted);

        ob_start();
        imagepng($img);
        $binary = ob_get_clean();
        imagedestroy($img);

        if (is_string($binary)) {
            Storage::disk('public')->put($path, $binary);
        }
    }
}
