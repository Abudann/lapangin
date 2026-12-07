<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Promo;
use App\Models\User;
use Database\Seeders\MasterDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingAndReportingTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $otherMember;

    private Lapangan $lapangan;

    private MetodePembayaran $metode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(MasterDataSeeder::class);

        $this->admin = User::factory()->admin()->create();
        $this->member = User::factory()->create([
            'email' => 'member.rahasiaku@example.test',
            'no_telp' => '081299998888',
        ]);
        $this->otherMember = User::factory()->create();
        $this->lapangan = Lapangan::query()->where('slug', 'futsal-arena-a')->firstOrFail();
        $this->metode = MetodePembayaran::query()->where('status_aktif', true)->firstOrFail();
    }

    public function test_member_checkout_prevents_slot_conflict_and_tracks_promo_quota(): void
    {
        $tanggal = now()->addDays(2)->toDateString();

        $promo = Promo::create([
            'kode_promo' => 'TEST20',
            'persen_diskon' => 20,
            'min_transaksi' => 100000,
            'kuota' => 3,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => true,
        ]);

        // Slot 17 (siang) + 18 (malam) -> biaya = harga_siang + harga_malam, diskon 20%
        $expectedBiaya = (float) $this->lapangan->harga_siang + (float) $this->lapangan->harga_malam;
        $expectedDiskon = round($expectedBiaya * 0.2, 2);
        $expectedBayar = round($expectedBiaya - $expectedDiskon, 2);

        $response = $this->actingAs($this->member)->post(route('member.booking.store'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => '17,18',
            'kode_promo' => 'TEST20',
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();

        $response->assertRedirect(route('member.booking.show', $booking->kode_booking))
            ->assertSessionHas('success');

        $this->assertSame('menunggu_bayar', $booking->status_booking);
        $this->assertSame($expectedBiaya, (float) $booking->total_biaya);
        $this->assertSame($expectedDiskon, (float) $booking->potongan_diskon);
        $this->assertSame($expectedBayar, (float) $booking->total_bayar);
        $this->assertCount(2, $booking->detailBookings);
        $this->assertSame(2, $promo->fresh()->kuota);

        // Member lain mencoba memesan slot 18 yang sama -> harus ditolak bentrok
        $conflictResponse = $this->actingAs($this->otherMember)->post(route('member.booking.store'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => '18',
        ]);

        $conflictResponse->assertRedirect(route('lapangan.show', ['slug' => $this->lapangan->slug, 'tanggal' => $tanggal]))
            ->assertSessionHas('error');

        $this->assertSame(1, Booking::query()->count());
    }

    public function test_member_cancel_and_overdue_auto_expire_release_slots_and_quota(): void
    {
        $tanggal = now()->addDays(3)->toDateString();

        $promo = Promo::create([
            'kode_promo' => 'BATAL10',
            'persen_diskon' => 10,
            'min_transaksi' => 50000,
            'kuota' => 2,
            'berlaku_sampai' => now()->addWeek()->toDateString(),
            'status_aktif' => true,
        ]);

        $this->actingAs($this->member)->post(route('member.booking.store'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => '10',
            'kode_promo' => 'BATAL10',
        ]);

        $booking = Booking::query()->latest('id')->firstOrFail();
        $this->assertSame(1, $promo->fresh()->kuota);

        // Member lain tidak boleh membatalkan booking
        $this->actingAs($this->otherMember)
            ->post(route('member.booking.cancel', $booking->kode_booking))
            ->assertStatus(403);

        // Pemilik membatalkan booking -> kuota promo kembali jadi 2 & slot 10 tersedia lagi
        $this->actingAs($this->member)
            ->post(route('member.booking.cancel', $booking->kode_booking))
            ->assertRedirect(route('member.booking.show', $booking->kode_booking))
            ->assertSessionHas('success');

        $this->assertSame('dibatalkan', $booking->fresh()->status_booking);
        $this->assertSame(2, $promo->fresh()->kuota);

        // Sekarang booking overdue di slot 10 harus otomatis kedaluwarsa ketika dicek
        $overdue = Booking::create([
            'kode_booking' => 'BK-OVER-9999',
            'member_id' => $this->otherMember->id,
            'promo_id' => null,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => 150000,
            'potongan_diskon' => 0,
            'total_bayar' => 150000,
            'status_booking' => 'menunggu_bayar',
            'batas_bayar' => now()->subMinutes(5),
        ]);
        DetailBooking::create([
            'booking_id' => $overdue->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal_main' => $tanggal,
            'jam_mulai' => '10:00:00',
            'jam_selesai' => '11:00:00',
            'durasi_jam' => 1,
            'subtotal' => 150000,
        ]);

        $this->getJson(route('lapangan.slots', ['slug' => $this->lapangan->slug, 'tanggal' => $tanggal]))
            ->assertStatus(200)
            ->assertJsonMissingExact(['booked_hours' => [10]]);

        $this->assertSame('kedaluwarsa', $overdue->fresh()->status_booking);
    }

    public function test_end_to_end_payment_verification_pdf_lacak_and_admin_reports(): void
    {
        Storage::fake('public');

        $tanggal = now()->addDays(4)->toDateString();

        $this->actingAs($this->member)->post(route('member.booking.store'), [
            'lapangan_id' => $this->lapangan->id,
            'tanggal' => $tanggal,
            'slots' => '19',
        ]);

        $booking = Booking::query()->with('detailBookings')->latest('id')->firstOrFail();

        // PDF belum boleh diunduh sebelum terkonfirmasi
        $this->actingAs($this->member)
            ->get(route('member.booking.pdf', $booking->kode_booking))
            ->assertStatus(403);

        // Member lain ditolak upload pembayaran
        $this->actingAs($this->otherMember)
            ->post(route('member.pembayaran.store', $booking->kode_booking), [
                'metode_id' => $this->metode->id,
                'jenis_bayar' => 'dp',
                'bukti_transfer' => UploadedFile::fake()->image('dp.jpg'),
            ])
            ->assertStatus(403);

        // Member upload bukti DP 50%
        $this->actingAs($this->member)
            ->post(route('member.pembayaran.store', $booking->kode_booking), [
                'metode_id' => $this->metode->id,
                'jenis_bayar' => 'dp',
                'bukti_transfer' => UploadedFile::fake()->image('dp-transfer.jpg'),
            ])
            ->assertRedirect(route('member.booking.show', $booking->kode_booking))
            ->assertSessionHas('success');

        $booking->refresh();
        $pembayaran = $booking->pembayaran;

        $this->assertNotNull($pembayaran);
        $this->assertSame('menunggu_verifikasi', $booking->status_booking);
        $this->assertSame('dp', $pembayaran->jenis_bayar);
        $this->assertSame(round((float) $booking->total_bayar * 0.5, 2), (float) $pembayaran->jumlah_bayar);
        Storage::disk('public')->assertExists($pembayaran->bukti_transfer);
        $this->assertStringStartsWith('/storage/bukti-transfer/', (string) $pembayaran->buktiUrl());

        // Admin tidak boleh menolak tanpa catatan
        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verify', $pembayaran), [
                'keputusan' => 'ditolak',
                'catatan_admin' => '',
            ])
            ->assertSessionHasErrors('catatan_admin');

        // Admin menolak dengan catatan jelas
        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verify', $pembayaran), [
                'keputusan' => 'ditolak',
                'catatan_admin' => 'Foto bukti transfer terpotong, mohon unggah ulang.',
            ])
            ->assertSessionHas('success');

        $this->assertSame('ditolak', $booking->fresh()->status_booking);
        $this->assertSame('ditolak', $pembayaran->fresh()->status_verifikasi);

        // Member unggah ulang dengan bukti PDF Lunas
        $oldPath = $pembayaran->bukti_transfer;
        $this->actingAs($this->member)
            ->post(route('member.pembayaran.store', $booking->kode_booking), [
                'metode_id' => $this->metode->id,
                'jenis_bayar' => 'lunas',
                'bukti_transfer' => UploadedFile::fake()->create('slip-lunas.pdf', 120, 'application/pdf'),
            ])
            ->assertRedirect(route('member.booking.show', $booking->kode_booking))
            ->assertSessionHas('success');

        $pembayaran->refresh();
        $this->assertSame('menunggu', $pembayaran->status_verifikasi);
        $this->assertSame('lunas', $pembayaran->jenis_bayar);
        Storage::disk('public')->assertMissing($oldPath);
        Storage::disk('public')->assertExists($pembayaran->bukti_transfer);

        // Admin menyetujui pembayaran -> status booking menjadi terkonfirmasi
        $this->actingAs($this->admin)
            ->post(route('admin.pembayaran.verify', $pembayaran), [
                'keputusan' => 'diterima',
            ])
            ->assertSessionHas('success');

        $this->assertSame('terkonfirmasi', $booking->fresh()->status_booking);
        $this->assertSame('diterima', $pembayaran->fresh()->status_verifikasi);

        // Member dapat mengunduh Bukti Booking PDF asli
        $pdfRes = $this->actingAs($this->member)->get(route('member.booking.pdf', $booking->kode_booking));
        $pdfRes->assertStatus(200);
        $this->assertStringContainsString('application/pdf', (string) $pdfRes->headers->get('content-type'));
        $this->assertStringStartsWith('%PDF-', $pdfRes->getContent());

        // Halaman publik /lacak menampilkan kode & status tanpa data pribadi member saat diakses tamu
        auth()->logout();
        $this->get(route('booking.track', ['kode' => $booking->kode_booking]))
            ->assertStatus(200)
            ->assertSee($booking->kode_booking)
            ->assertSee('Futsal Arena A')
            ->assertDontSee($this->member->email)
            ->assertDontSee($this->member->no_telp);

        // Admin halaman Data Booking + endpoint JSON Yajra DataTables + Tandai Selesai
        $this->actingAs($this->admin)->get(route('admin.booking.index'))->assertStatus(200);
        $this->actingAs($this->admin)
            ->getJson(route('admin.booking.data', ['status' => 'terkonfirmasi', 'search' => ['value' => $booking->kode_booking]]))
            ->assertStatus(200)
            ->assertJsonStructure(['draw', 'recordsTotal', 'recordsFiltered', 'data'])
            ->assertJsonFragment(['kode_booking' => $booking->kode_booking]);

        $this->actingAs($this->admin)
            ->patch(route('admin.booking.complete', $booking))
            ->assertSessionHas('success');
        $this->assertSame('selesai', $booking->fresh()->status_booking);

        // Admin Laporan HTML, PDF, dan Excel (.xlsx)
        $filterParams = [
            'dari' => now()->toDateString(),
            'sampai' => now()->toDateString(),
            'status' => 'valid',
        ];

        $this->actingAs($this->admin)
            ->get(route('admin.laporan.index', $filterParams))
            ->assertStatus(200)
            ->assertSee($booking->kode_booking);

        $laporanPdf = $this->actingAs($this->admin)->get(route('admin.laporan.pdf', $filterParams));
        $laporanPdf->assertStatus(200);
        $this->assertStringStartsWith('%PDF-', $laporanPdf->getContent());

        $laporanExcel = $this->actingAs($this->admin)->get(route('admin.laporan.excel', $filterParams));
        $laporanExcel->assertStatus(200);
        $this->assertStringContainsString('.xlsx', (string) $laporanExcel->headers->get('content-disposition'));
    }

    public function test_past_lunas_booking_auto_completes_on_page_load_while_past_dp_stays_confirmed(): void
    {
        $yesterday = now()->subDay()->toDateString();

        $lunasBooking = Booking::create([
            'kode_booking' => 'BK-FEAT-LUNAS',
            'member_id' => $this->member->id,
            'tanggal_booking' => $yesterday,
            'total_biaya' => 150000,
            'potongan_diskon' => 0,
            'total_bayar' => 150000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->subDay(),
        ]);
        DetailBooking::create([
            'booking_id' => $lunasBooking->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal_main' => $yesterday,
            'jam_mulai' => '18:00:00',
            'jam_selesai' => '19:00:00',
            'durasi_jam' => 1,
            'subtotal' => 150000,
        ]);
        Pembayaran::create([
            'booking_id' => $lunasBooking->id,
            'metode_id' => $this->metode->id,
            'admin_id' => $this->admin->id,
            'jenis_bayar' => 'lunas',
            'jumlah_bayar' => 150000,
            'bukti_transfer' => 'bukti-transfer/feat-lunas.jpg',
            'tanggal_bayar' => now()->subDay(),
            'status_verifikasi' => 'diterima',
        ]);

        $dpBooking = Booking::create([
            'kode_booking' => 'BK-FEAT-DP',
            'member_id' => $this->member->id,
            'tanggal_booking' => $yesterday,
            'total_biaya' => 150000,
            'potongan_diskon' => 0,
            'total_bayar' => 150000,
            'status_booking' => 'terkonfirmasi',
            'batas_bayar' => now()->subDay(),
        ]);
        DetailBooking::create([
            'booking_id' => $dpBooking->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal_main' => $yesterday,
            'jam_mulai' => '19:00:00',
            'jam_selesai' => '20:00:00',
            'durasi_jam' => 1,
            'subtotal' => 150000,
        ]);
        Pembayaran::create([
            'booking_id' => $dpBooking->id,
            'metode_id' => $this->metode->id,
            'admin_id' => $this->admin->id,
            'jenis_bayar' => 'dp',
            'jumlah_bayar' => 75000,
            'bukti_transfer' => 'bukti-transfer/feat-dp.jpg',
            'tanggal_bayar' => now()->subDay(),
            'status_verifikasi' => 'diterima',
        ]);

        // Begitu member membuka halaman riwayat booking, transaksi lunas yang sudah lewat otomatis menjadi 'selesai',
        // sedangkan transaksi DP 50% tetap 'terkonfirmasi' sampai diselesaikan manual oleh admin.
        $this->actingAs($this->member)
            ->get(route('member.booking.index'))
            ->assertStatus(200);

        $this->assertSame('selesai', $lunasBooking->fresh()->status_booking);
        $this->assertSame('terkonfirmasi', $dpBooking->fresh()->status_booking);

        // Admin tetap bisa menandai booking DP selesai secara manual setelah pelunasan di lokasi
        $this->actingAs($this->admin)
            ->patch(route('admin.booking.complete', $dpBooking))
            ->assertSessionHas('success');

        $this->assertSame('selesai', $dpBooking->fresh()->status_booking);
    }
}
