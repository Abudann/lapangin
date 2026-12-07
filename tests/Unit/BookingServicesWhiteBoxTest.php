<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Promo;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Services\PromoService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use InvalidArgumentException;
use Tests\TestCase;

class BookingServicesWhiteBoxTest extends TestCase
{
    use RefreshDatabase;

    private PricingService $pricing;

    private PromoService $promo;

    private BookingService $bookingService;

    private Lapangan $lapangan;

    private User $member;

    protected function setUp(): void
    {
        parent::setUp();

        $this->pricing = app(PricingService::class);
        $this->promo = app(PromoService::class);
        $this->bookingService = app(BookingService::class);

        $kategori = KategoriOlahraga::create([
            'nama_kategori' => 'Futsal',
            'slug' => 'futsal',
            'deskripsi' => 'Lapangan futsal',
        ]);

        $this->lapangan = Lapangan::create([
            'kategori_id' => $kategori->id,
            'nama_lapangan' => 'Futsal Unit A',
            'slug' => 'futsal-unit-a',
            'lokasi' => 'Lantai 1',
            'permukaan' => 'Vinyl',
            'ukuran' => '25x15m',
            'kapasitas' => 10,
            'fasilitas' => ['Parkir'],
            'deskripsi' => 'Test court',
            'harga_siang' => 100000,
            'harga_malam' => 150000,
            'status_aktif' => true,
        ]);

        $this->member = User::factory()->create();
    }

    public function test_pricing_service_rates_slots_and_dp_calculation(): void
    {
        $this->assertSame(100000.0, $this->pricing->hitungTarifPerJam($this->lapangan, 17));
        $this->assertSame(150000.0, $this->pricing->hitungTarifPerJam($this->lapangan, 18));

        $rincian = $this->pricing->hitungRincianSlots($this->lapangan, [18, 17, 18]);
        $this->assertCount(2, $rincian['items']);
        $this->assertSame('17:00:00', $rincian['items'][0]['jam_mulai']);
        $this->assertSame('18:00:00', $rincian['items'][1]['jam_mulai']);
        $this->assertSame(250000.0, $rincian['total_biaya']);

        $this->assertSame(125000.0, $this->pricing->hitungJumlahBayar(250000.0, 'dp'));
        $this->assertSame(250000.0, $this->pricing->hitungJumlahBayar(250000.0, 'lunas'));
    }

    public function test_pricing_service_rejects_invalid_hours_empty_slots_and_invalid_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->hitungTarifPerJam($this->lapangan, 6);
    }

    public function test_pricing_service_rejects_empty_slots(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->hitungRincianSlots($this->lapangan, []);
    }

    public function test_pricing_service_rejects_invalid_payment_type(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->pricing->hitungJumlahBayar(100000.0, 'cicilan');
    }

    public function test_promo_service_covers_all_validation_branches(): void
    {
        // 1. Kosong -> valid tanpa diskon
        $empty = $this->promo->validasiPromo(null, 200000.0);
        $this->assertTrue($empty['valid']);
        $this->assertNull($empty['promo']);
        $this->assertSame(0.0, $empty['potongan']);
        $this->assertSame(200000.0, $empty['total_bayar']);

        // 2. Tidak ditemukan
        $missing = $this->promo->validasiPromo('NGASAL99', 200000.0);
        $this->assertFalse($missing['valid']);

        // 3. Nonaktif
        Promo::create([
            'kode_promo' => 'OFF10',
            'persen_diskon' => 10,
            'min_transaksi' => 100000,
            'kuota' => 5,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => false,
        ]);
        $inactive = $this->promo->validasiPromo('OFF10', 200000.0);
        $this->assertFalse($inactive['valid']);

        // 4. Kedaluwarsa
        Promo::create([
            'kode_promo' => 'EXP10',
            'persen_diskon' => 10,
            'min_transaksi' => 100000,
            'kuota' => 5,
            'berlaku_sampai' => now()->subDay()->toDateString(),
            'status_aktif' => true,
        ]);
        $expired = $this->promo->validasiPromo('EXP10', 200000.0);
        $this->assertFalse($expired['valid']);

        // 5. Kuota habis
        Promo::create([
            'kode_promo' => 'HABIS10',
            'persen_diskon' => 10,
            'min_transaksi' => 100000,
            'kuota' => 0,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => true,
        ]);
        $noQuota = $this->promo->validasiPromo('HABIS10', 200000.0);
        $this->assertFalse($noQuota['valid']);

        // 6. Kurang dari min_transaksi + 7. Valid (case-insensitive)
        Promo::create([
            'kode_promo' => 'HEMAT20',
            'persen_diskon' => 20,
            'min_transaksi' => 150000,
            'kuota' => 10,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => true,
        ]);
        $belowMin = $this->promo->validasiPromo('HEMAT20', 100000.0);
        $this->assertFalse($belowMin['valid']);

        $valid = $this->promo->validasiPromo(' hemat20 ', 250000.0);
        $this->assertTrue($valid['valid']);
        $this->assertSame(50000.0, $valid['potongan']);
        $this->assertSame(200000.0, $valid['total_bayar']);
    }

    public function test_is_bentrok_and_expire_overdue_bookings_work_accurately(): void
    {
        $tanggal = now()->addDay()->toDateString();

        $promo = Promo::create([
            'kode_promo' => 'AUTOEXP',
            'persen_diskon' => 10,
            'min_transaksi' => 50000,
            'kuota' => 4,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => true,
        ]);

        // Booking terkonfirmasi di jam 18:00-19:00
        $confirmed = Booking::create([
            'kode_booking' => 'BK-UNIT-0001',
            'member_id' => $this->member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 150000,
            'potongan_diskon' => 0,
            'total_bayar' => 150000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->addHour(),
        ]);
        DetailBooking::create([
            'booking_id' => $confirmed->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'durasi_jam' => 1,
            'subtotal' => 150000,
        ]);

        $this->assertTrue($this->bookingService->isBentrok($this->lapangan->id, $tanggal, '18:00:00', '19:00:00'));
        $this->assertFalse($this->bookingService->isBentrok($this->lapangan->id, $tanggal, '17:00:00', '18:00:00'));
        $this->assertFalse($this->bookingService->isBentrok($this->lapangan->id, $tanggal, '19:00:00', '20:00:00'));

        // Booking overdue menunggu_bayar di jam 19:00-20:00 tidak dianggap bentrok & akan kedaluwarsa + kuota promo kembali
        $overdue = Booking::create([
            'kode_booking' => 'BK-UNIT-0002',
            'member_id' => $this->member->id,
            'promo_id' => $promo->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 150000,
            'potongan_diskon' => 15000,
            'total_bayar' => 135000,
            'status_booking' => 'menunggu_bayar',
            'batas_bayar' => now()->subMinute(),
        ]);
        DetailBooking::create([
            'booking_id' => $overdue->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'durasi_jam' => 1,
            'subtotal' => 150000,
        ]);

        $this->assertFalse($this->bookingService->isBentrok($this->lapangan->id, $tanggal, '19:00:00', '20:00:00'));

        $expiredCount = $this->bookingService->expireOverdueBookings();
        $this->assertSame(1, $expiredCount);
        $this->assertSame('kedaluwarsa', $overdue->fresh()->status_booking);
        $this->assertSame(5, $promo->fresh()->kuota);
    }

    public function test_cancel_by_admin_cancels_active_booking_restores_promo_and_rejects_completed(): void
    {
        $promo = Promo::create([
            'kode_promo' => 'ADMBATAL',
            'persen_diskon' => 10,
            'min_transaksi' => 50000,
            'kuota' => 3,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => true,
        ]);

        $confirmed = Booking::create([
            'kode_booking' => 'BK-UNIT-ADM1',
            'member_id' => $this->member->id,
            'promo_id' => $promo->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 150000,
            'potongan_diskon' => 15000,
            'total_bayar' => 135000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->addHour(),
        ]);

        $cancelled = $this->bookingService->cancelByAdmin($confirmed);
        $this->assertSame('dibatalkan', $cancelled->status_booking);
        $this->assertSame(4, $promo->fresh()->kuota);

        $completed = Booking::create([
            'kode_booking' => 'BK-UNIT-ADM2',
            'member_id' => $this->member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 150000,
            'potongan_diskon' => 0,
            'total_bayar' => 150000,
            'status_booking' => 'selesai',
            'batas_bayar' => now()->addHour(),
        ]);

        $this->expectException(DomainException::class);
        $this->bookingService->cancelByAdmin($completed);
    }

    public function test_complete_finished_lunas_bookings_only_completes_past_lunas_not_dp_or_ongoing(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-12-07 15:30:00', config('app.timezone')));

        try {
            $admin = User::factory()->admin()->create();
            $metode = MetodePembayaran::create([
                'nama_metode' => 'Transfer BCA',
                'nomor_rekening' => '1234567890',
                'atas_nama' => 'LapangIn Test',
                'status_aktif' => true,
            ]);

            // 1. Lunas & seluruh slot hari ini sudah berakhir (13:00-15:00) -> harus otomatis selesai
            $lunasPastToday = Booking::create([
                'kode_booking' => 'BK-AUTO-LUNAS1',
                'member_id' => $this->member->id,
                'tanggal_booking' => '2026-12-07',
                'total_biaya' => 200000,
                'potongan_diskon' => 0,
                'total_bayar' => 200000,
                'status_booking' => 'terkonfirmasi',
                'batas_bayar' => now()->subHours(3),
            ]);
            DetailBooking::create([
                'booking_id' => $lunasPastToday->id,
                'lapangan_id' => $this->lapangan->id,
                'tanggal_main' => '2026-12-07',
                'jam_mulai' => '13:00:00',
                'jam_selesai' => '14:00:00',
                'durasi_jam' => 1,
                'subtotal' => 100000,
            ]);
            DetailBooking::create([
                'booking_id' => $lunasPastToday->id,
                'lapangan_id' => $this->lapangan->id,
                'tanggal_main' => '2026-12-07',
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
                'durasi_jam' => 1,
                'subtotal' => 100000,
            ]);
            Pembayaran::create([
                'booking_id' => $lunasPastToday->id,
                'metode_id' => $metode->id,
                'admin_id' => $admin->id,
                'jenis_bayar' => 'lunas',
                'jumlah_bayar' => 200000,
                'bukti_transfer' => 'bukti-transfer/lunas-1.jpg',
                'tanggal_bayar' => now()->subHours(4),
                'status_verifikasi' => 'diterima',
            ]);

            // 2. Lunas tapi slot terakhir (15:00-16:00) masih berjalan di pukul 15:30 -> tetap terkonfirmasi
            $lunasOngoing = Booking::create([
                'kode_booking' => 'BK-AUTO-LUNAS2',
                'member_id' => $this->member->id,
                'tanggal_booking' => '2026-12-07',
                'total_biaya' => 200000,
                'potongan_diskon' => 0,
                'total_bayar' => 200000,
                'status_booking' => 'terkonfirmasi',
                'batas_bayar' => now()->subHours(2),
            ]);
            DetailBooking::create([
                'booking_id' => $lunasOngoing->id,
                'lapangan_id' => $this->lapangan->id,
                'tanggal_main' => '2026-12-07',
                'jam_mulai' => '14:00:00',
                'jam_selesai' => '15:00:00',
                'durasi_jam' => 1,
                'subtotal' => 100000,
            ]);
            DetailBooking::create([
                'booking_id' => $lunasOngoing->id,
                'lapangan_id' => $this->lapangan->id,
                'tanggal_main' => '2026-12-07',
                'jam_mulai' => '15:00:00',
                'jam_selesai' => '16:00:00',
                'durasi_jam' => 1,
                'subtotal' => 100000,
            ]);
            Pembayaran::create([
                'booking_id' => $lunasOngoing->id,
                'metode_id' => $metode->id,
                'admin_id' => $admin->id,
                'jenis_bayar' => 'lunas',
                'jumlah_bayar' => 200000,
                'bukti_transfer' => 'bukti-transfer/lunas-2.jpg',
                'tanggal_bayar' => now()->subHours(3),
                'status_verifikasi' => 'diterima',
            ]);

            // 3. DP 50% walau jam mainnya sudah lewat kemarin -> tetap terkonfirmasi (harus manual admin)
            $dpPast = Booking::create([
                'kode_booking' => 'BK-AUTO-DP1',
                'member_id' => $this->member->id,
                'tanggal_booking' => '2026-12-06',
                'total_biaya' => 150000,
                'potongan_diskon' => 0,
                'total_bayar' => 150000,
                'status_booking' => 'terkonfirmasi',
                'batas_bayar' => now()->subDay(),
            ]);
            DetailBooking::create([
                'booking_id' => $dpPast->id,
                'lapangan_id' => $this->lapangan->id,
                'tanggal_main' => '2026-12-06',
                'jam_mulai' => '18:00:00',
                'jam_selesai' => '19:00:00',
                'durasi_jam' => 1,
                'subtotal' => 150000,
            ]);
            Pembayaran::create([
                'booking_id' => $dpPast->id,
                'metode_id' => $metode->id,
                'admin_id' => $admin->id,
                'jenis_bayar' => 'dp',
                'jumlah_bayar' => 75000,
                'bukti_transfer' => 'bukti-transfer/dp-1.jpg',
                'tanggal_bayar' => now()->subDay(),
                'status_verifikasi' => 'diterima',
            ]);

            // 4. Lunas kemarin (20:00-21:00) -> harus otomatis selesai
            $lunasYesterday = Booking::create([
                'kode_booking' => 'BK-AUTO-LUNAS3',
                'member_id' => $this->member->id,
                'tanggal_booking' => '2026-12-06',
                'total_biaya' => 150000,
                'potongan_diskon' => 0,
                'total_bayar' => 150000,
                'status_booking' => 'terkonfirmasi',
                'batas_bayar' => now()->subDay(),
            ]);
            DetailBooking::create([
                'booking_id' => $lunasYesterday->id,
                'lapangan_id' => $this->lapangan->id,
                'tanggal_main' => '2026-12-06',
                'jam_mulai' => '20:00:00',
                'jam_selesai' => '21:00:00',
                'durasi_jam' => 1,
                'subtotal' => 150000,
            ]);
            Pembayaran::create([
                'booking_id' => $lunasYesterday->id,
                'metode_id' => $metode->id,
                'admin_id' => $admin->id,
                'jenis_bayar' => 'lunas',
                'jumlah_bayar' => 150000,
                'bukti_transfer' => 'bukti-transfer/lunas-3.jpg',
                'tanggal_bayar' => now()->subDay(),
                'status_verifikasi' => 'diterima',
            ]);

            $completedCount = $this->bookingService->completeFinishedLunasBookings();

            $this->assertSame(2, $completedCount);
            $this->assertSame('selesai', $lunasPastToday->fresh()->status_booking);
            $this->assertSame('terkonfirmasi', $lunasOngoing->fresh()->status_booking);
            $this->assertSame('terkonfirmasi', $dpPast->fresh()->status_booking);
            $this->assertSame('selesai', $lunasYesterday->fresh()->status_booking);
        } finally {
            Carbon::setTestNow();
        }
    }
}
