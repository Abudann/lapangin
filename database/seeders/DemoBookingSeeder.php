<?php

namespace Database\Seeders;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Promo;
use App\Models\User;
use App\Services\PricingService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class DemoBookingSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::query()->where('role', 'admin')->first();
        $members = User::query()->where('role', 'member')->orderBy('id')->get();
        $courts = Lapangan::query()->where('status_aktif', true)->orderBy('id')->get();
        $metodes = MetodePembayaran::query()->where('status_aktif', true)->orderBy('id')->get();

        if ($members->isEmpty() || $courts->isEmpty() || $metodes->isEmpty()) {
            return;
        }

        $pricing = app(PricingService::class);
        $promo = Promo::query()
            ->where('kode_promo', 'HEMAT10')
            ->where('status_aktif', true)
            ->first();

        $member1 = $members[0];
        $member2 = $members[1] ?? $member1;

        $court0 = $courts[0];
        $court1 = $courts[1] ?? $court0;
        $court2 = $courts[2] ?? $court0;

        $metode0 = $metodes[0];
        $metode1 = $metodes[1] ?? $metode0;

        $scenarios = [
            [
                'kode' => 'BK-DEMO-0001',
                'member' => $member1,
                'court' => $court0,
                'tanggal_booking' => now()->subDays(3)->toDateString(),
                'tanggal_main' => now()->subDays(2)->toDateString(),
                'slots' => [19, 20],
                'promo' => null,
                'status_booking' => 'selesai',
                'batas_bayar' => now()->subDays(3)->addHour(),
                'payment' => [
                    'metode' => $metode0,
                    'jenis' => 'lunas',
                    'status' => 'diterima',
                    'admin_id' => $admin?->id,
                    'catatan' => null,
                    'tanggal_bayar' => now()->subDays(3)->addMinutes(18),
                    'proof' => 'bukti-transfer/demo-0001.png',
                ],
            ],
            [
                'kode' => 'BK-DEMO-0002',
                'member' => $member1,
                'court' => $court1,
                'tanggal_booking' => now()->toDateString(),
                'tanggal_main' => now()->addDay()->toDateString(),
                'slots' => [17, 18],
                'promo' => $promo,
                'status_booking' => 'terkonfirmasi',
                'batas_bayar' => now()->addHour(),
                'payment' => [
                    'metode' => $metode1,
                    'jenis' => 'dp',
                    'status' => 'diterima',
                    'admin_id' => $admin?->id,
                    'catatan' => null,
                    'tanggal_bayar' => now()->subMinutes(25),
                    'proof' => 'bukti-transfer/demo-0002.png',
                ],
            ],
            [
                'kode' => 'BK-DEMO-0003',
                'member' => $member2,
                'court' => $court0,
                'tanggal_booking' => now()->toDateString(),
                'tanggal_main' => now()->addDay()->toDateString(),
                'slots' => [19, 20],
                'promo' => null,
                'status_booking' => 'menunggu_verifikasi',
                'batas_bayar' => now()->addHour(),
                'payment' => [
                    'metode' => $metode0,
                    'jenis' => 'lunas',
                    'status' => 'menunggu',
                    'admin_id' => null,
                    'catatan' => null,
                    'tanggal_bayar' => now()->subMinutes(8),
                    'proof' => 'bukti-transfer/demo-0003.png',
                ],
            ],
            [
                'kode' => 'BK-DEMO-0004',
                'member' => $member1,
                'court' => $court2,
                'tanggal_booking' => now()->toDateString(),
                'tanggal_main' => now()->addDays(2)->toDateString(),
                'slots' => [15],
                'promo' => null,
                'status_booking' => 'menunggu_bayar',
                'batas_bayar' => now()->addMinutes(50),
                'payment' => null,
            ],
            [
                'kode' => 'BK-DEMO-0005',
                'member' => $member2,
                'court' => $court0,
                'tanggal_booking' => now()->toDateString(),
                'tanggal_main' => now()->addDays(3)->toDateString(),
                'slots' => [20],
                'promo' => null,
                'status_booking' => 'ditolak',
                'batas_bayar' => now()->addMinutes(40),
                'payment' => [
                    'metode' => $metode0,
                    'jenis' => 'dp',
                    'status' => 'ditolak',
                    'admin_id' => $admin?->id,
                    'catatan' => 'Foto bukti transfer buram dan nominal transfer kurang dari 50%. Silakan unggah ulang.',
                    'tanggal_bayar' => now()->subMinutes(15),
                    'proof' => 'bukti-transfer/demo-0005.png',
                ],
            ],
        ];

        foreach ($scenarios as $item) {
            $rincian = $pricing->hitungRincianSlots($item['court'], $item['slots']);
            $totalBiaya = $rincian['total_biaya'];
            $usePromo = $item['promo'] instanceof Promo && $totalBiaya >= (float) $item['promo']->min_transaksi
                ? $item['promo']
                : null;
            $potongan = $usePromo
                ? round($totalBiaya * ((int) $usePromo->persen_diskon / 100), 2)
                : 0.0;
            $totalBayar = max(0.0, round($totalBiaya - $potongan, 2));

            $booking = Booking::query()->firstOrCreate(
                ['kode_booking' => $item['kode']],
                [
                    'member_id' => $item['member']->id,
                    'promo_id' => $usePromo?->id,
                    'tanggal_booking' => $item['tanggal_booking'],
                    'total_biaya' => $totalBiaya,
                    'potongan_diskon' => $potongan,
                    'total_bayar' => $totalBayar,
                    'status_booking' => $item['status_booking'],
                    'batas_bayar' => $item['batas_bayar'],
                ]
            );

            if ($booking->wasRecentlyCreated && $usePromo !== null && $usePromo->kuota > 0) {
                Promo::query()->whereKey($usePromo->id)->where('kuota', '>', 0)->decrement('kuota');
            }

            foreach ($rincian['items'] as $slot) {
                DetailBooking::query()->firstOrCreate(
                    [
                        'booking_id' => $booking->id,
                        'lapangan_id' => $item['court']->id,
                        'tanggal_main' => $item['tanggal_main'],
                        'jam_mulai' => $slot['jam_mulai'],
                    ],
                    [
                        'jam_selesai' => $slot['jam_selesai'],
                        'durasi_jam' => $slot['durasi_jam'],
                        'subtotal' => $slot['subtotal'],
                    ]
                );
            }

            if ($item['payment'] !== null) {
                $pay = $item['payment'];
                $jumlahBayar = $pricing->hitungJumlahBayar($totalBayar, $pay['jenis']);
                $this->ensureDemoProofImage(
                    $pay['proof'],
                    $item['kode'],
                    $pay['metode']->nama_metode,
                    'Rp' . number_format($jumlahBayar, 0, ',', '.')
                );

                Pembayaran::query()->firstOrCreate(
                    ['booking_id' => $booking->id],
                    [
                        'metode_id' => $pay['metode']->id,
                        'admin_id' => $pay['admin_id'],
                        'jenis_bayar' => $pay['jenis'],
                        'jumlah_bayar' => $jumlahBayar,
                        'bukti_transfer' => $pay['proof'],
                        'tanggal_bayar' => $pay['tanggal_bayar'],
                        'status_verifikasi' => $pay['status'],
                        'catatan_admin' => $pay['catatan'],
                    ]
                );
            }
        }
    }

    private function ensureDemoProofImage(string $path, string $kodeBooking, string $metode, string $nominal): void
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
        imagestring($img, 2, 60, 320, 'Digenerate otomatis oleh DemoBookingSeeder untuk simulasi verifikasi.', $muted);

        ob_start();
        imagepng($img);
        $binary = ob_get_clean();
        imagedestroy($img);

        if (is_string($binary)) {
            Storage::disk('public')->put($path, $binary);
        }
    }
}
