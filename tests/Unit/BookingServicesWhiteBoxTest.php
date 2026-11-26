<?php

namespace Tests\Unit;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\Promo;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PricingService;
use App\Services\PromoService;
use DomainException;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
}
