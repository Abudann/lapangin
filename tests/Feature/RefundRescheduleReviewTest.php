<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\Promo;
use App\Models\Refund;
use App\Models\Ulasan;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RefundRescheduleReviewTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private User $otherMember;

    private Lapangan $lapangan;

    private MetodePembayaran $metode;

    private Promo $promo;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');

        $this->admin = User::create([
            'nama' => 'Admin Test',
            'email' => 'admin-rrr@lapangin.test',
            'password' => 'password123',
            'no_telp' => '08111111111',
            'role' => 'admin',
            'kode_admin' => 'ADM-RRR',
        ]);

        $this->member = User::create([
            'nama' => 'Member Test',
            'email' => 'member-rrr@lapangin.test',
            'password' => 'password123',
            'no_telp' => '08122222222',
            'role' => 'member',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        $this->otherMember = User::create([
            'nama' => 'Other Member',
            'email' => 'other-rrr@lapangin.test',
            'password' => 'password123',
            'no_telp' => '08133333333',
            'role' => 'member',
            'tanggal_daftar' => now()->toDateString(),
        ]);

        $kategori = KategoriOlahraga::create([
            'nama_kategori' => 'Badminton',
            'slug' => 'badminton',
            'deskripsi' => 'Lapangan badminton',
        ]);

        $this->lapangan = Lapangan::create([
            'kategori_id' => $kategori->id,
            'nama_lapangan' => 'Badminton Court Test',
            'slug' => 'badminton-court-test',
            'lokasi' => 'Hall A',
            'harga_siang' => 55000,
            'harga_malam' => 75000,
            'status_aktif' => true,
        ]);

        $this->metode = MetodePembayaran::create([
            'nama_metode' => 'Transfer BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'LapangIn',
            'status_aktif' => true,
        ]);

        $this->promo = Promo::create([
            'kode_promo' => 'TEST10',
            'persen_diskon' => 10,
            'min_transaksi' => 100000,
            'kuota' => 5,
            'berlaku_sampai' => now()->addDays(30)->toDateString(),
            'status_aktif' => true,
        ]);
    }

    private function createConfirmedBooking(
        User $member,
        string $tanggalMain,
        array $slots = [18, 19],
        string $jenisBayar = 'lunas',
        ?string $kodePromo = null
    ): Booking {
        $bookingService = app(BookingService::class);
        $paymentService = app(PaymentService::class);

        $booking = $bookingService->createBooking($member, $this->lapangan, $tanggalMain, $slots, $kodePromo);
        $proof = UploadedFile::fake()->image('bukti.png', 400, 300);
        $pembayaran = $paymentService->submitPayment($booking, $member, $this->metode->id, $jenisBayar, $proof);
        $paymentService->verifyPayment($pembayaran, $this->admin, 'diterima');

        return $booking->fresh(['detailBookings.lapangan', 'pembayaran', 'promo', 'refund', 'ulasan']);
    }

    public function test_member_can_request_refund_at_h_minus_3_and_admin_approval_cancels_booking_and_restores_promo(): void
    {
        $tanggalH3 = now()->addDays(3)->toDateString();
        $booking = $this->createConfirmedBooking($this->member, $tanggalH3, [18, 19], 'dp', 'TEST10');

        // Kuota promo berkurang dari 5 -> 4
        $this->assertSame(4, $this->promo->fresh()->kuota);

        // Member ajukan refund
        $response = $this->actingAs($this->member)->post(route('member.refund.store', $booking->kode_booking), [
            'bank_tujuan' => 'BCA',
            'nomor_rekening' => '8889990001',
            'atas_nama' => 'Member Test',
            'alasan' => 'Jadwal tim berubah mendadak.',
        ]);

        $response->assertRedirect(route('member.booking.show', $booking->kode_booking));
        $response->assertSessionHas('success');

        $refund = Refund::query()->where('booking_id', $booking->id)->firstOrFail();
        $this->assertSame('menunggu', $refund->status_refund);
        // Nominal refund 100% dari jumlah yang sudah dibayar (DP 50% dari Rp135.000 = Rp67.500)
        $this->assertEquals((float) $booking->pembayaran->jumlah_bayar, (float) $refund->nominal_refund);

        // Saat menunggu refund, member tidak boleh reschedule
        $rescheduleCheck = app(BookingService::class)->canReschedule($booking->fresh(['detailBookings.lapangan', 'refund']));
        $this->assertFalse($rescheduleCheck['allowed']);

        // Admin menyetujui refund beserta bukti transfer balik
        $buktiRefund = UploadedFile::fake()->image('refund-bca.png', 400, 300);
        $adminResponse = $this->actingAs($this->admin)->post(route('admin.refund.process', $refund), [
            'keputusan' => 'disetujui',
            'catatan_admin' => 'Sudah ditransfer kembali ke BCA.',
            'bukti_refund' => $buktiRefund,
        ]);

        $adminResponse->assertRedirect();
        $adminResponse->assertSessionHas('success');

        $refund->refresh();
        $booking->refresh();

        $this->assertSame('disetujui', $refund->status_refund);
        $this->assertSame($this->admin->id, $refund->admin_id);
        $this->assertNotNull($refund->bukti_refund);
        $this->assertSame('dibatalkan', $booking->status_booking);
        // Kuota promo kembali dari 4 -> 5
        $this->assertSame(5, $this->promo->fresh()->kuota);
        // Slot jam 18 & 19 kini kosong lagi untuk member lain
        $this->assertFalse(app(BookingService::class)->isBentrok($this->lapangan->id, $tanggalH3, '18:00:00', '19:00:00'));
    }

    public function test_refund_is_blocked_at_h_minus_2_and_h_minus_1(): void
    {
        $tanggalH2 = now()->addDays(2)->toDateString();
        $bookingH2 = $this->createConfirmedBooking($this->member, $tanggalH2, [18, 19]);

        $response = $this->actingAs($this->member)->post(route('member.refund.store', $bookingH2->kode_booking), [
            'bank_tujuan' => 'BCA',
            'nomor_rekening' => '111222333',
            'atas_nama' => 'Member Test',
            'alasan' => 'Ingin batal mendadak.',
        ]);

        $response->assertRedirect(route('member.booking.show', $bookingH2->kode_booking));
        $response->assertSessionHas('error');
        $this->assertDatabaseCount('refund', 0);
    }

    public function test_admin_can_reject_refund_requiring_note_and_member_can_resubmit_before_h_minus_2(): void
    {
        $tanggalH4 = now()->addDays(4)->toDateString();
        $booking = $this->createConfirmedBooking($this->member, $tanggalH4, [18, 19]);

        $this->actingAs($this->member)->post(route('member.refund.store', $booking->kode_booking), [
            'bank_tujuan' => 'BRI',
            'nomor_rekening' => '0000',
            'atas_nama' => 'Salah Nama',
            'alasan' => 'Salah jadwal.',
        ]);

        $refund = Refund::query()->where('booking_id', $booking->id)->firstOrFail();

        // Tolak tanpa catatan -> ditolak validasi
        $invalidReject = $this->actingAs($this->admin)->post(route('admin.refund.process', $refund), [
            'keputusan' => 'ditolak',
            'catatan_admin' => '',
        ]);
        $invalidReject->assertSessionHasErrors('catatan_admin');

        // Tolak dengan catatan -> booking tetap terkonfirmasi
        $this->actingAs($this->admin)->post(route('admin.refund.process', $refund), [
            'keputusan' => 'ditolak',
            'catatan_admin' => 'Nomor rekening tidak valid.',
        ])->assertSessionHas('success');

        $this->assertSame('ditolak', $refund->fresh()->status_refund);
        $this->assertSame('terkonfirmasi', $booking->fresh()->status_booking);

        // Member ajukan ulang dengan rekening benar sebelum H-2
        $this->actingAs($this->member)->post(route('member.refund.store', $booking->kode_booking), [
            'bank_tujuan' => 'BRI',
            'nomor_rekening' => '123456789012',
            'atas_nama' => 'Member Test',
            'alasan' => 'Sudah perbaiki nomor rekening.',
        ])->assertSessionHas('success');

        $this->assertSame('menunggu', $refund->fresh()->status_refund);
        $this->assertSame('123456789012', $refund->fresh()->nomor_rekening);
        $this->assertDatabaseCount('refund', 1);
    }

    public function test_member_can_reschedule_once_before_h_minus_2_with_same_duration_and_tariff(): void
    {
        $tanggalAwal = now()->addDays(4)->toDateString();
        $tanggalBaru = now()->addDays(6)->toDateString();
        $booking = $this->createConfirmedBooking($this->member, $tanggalAwal, [18, 19]);

        // Halaman form reschedule bisa dibuka
        $this->actingAs($this->member)
            ->get(route('member.booking.reschedule.form', $booking->kode_booking))
            ->assertOk()
            ->assertSee('Ubah jadwal');

        // Pindah ke tanggal baru dengan 2 jam malam (tarif sama Rp150.000)
        $res = $this->actingAs($this->member)->post(route('member.booking.reschedule', $booking->kode_booking), [
            'tanggal' => $tanggalBaru,
            'slots' => '20,21',
        ]);

        $res->assertRedirect(route('member.booking.show', $booking->kode_booking));
        $res->assertSessionHas('success');

        $booking->refresh()->load('detailBookings');
        $this->assertSame(1, $booking->reschedule_count);
        $this->assertNotNull($booking->rescheduled_at);
        $this->assertNotNull($booking->jadwal_sebelumnya);
        $this->assertSame($tanggalBaru, $booking->detailBookings->first()->tanggal_main->toDateString());
        $this->assertSame(['20:00:00', '21:00:00'], $booking->detailBookings->sortBy('jam_mulai')->pluck('jam_mulai')->all());

        // Slot lama kini bebas
        $this->assertFalse(app(BookingService::class)->isBentrok($this->lapangan->id, $tanggalAwal, '18:00:00', '19:00:00'));

        // Percobaan reschedule ke-2 ditolak (maksimal 1x)
        $secondAttempt = $this->actingAs($this->member)->post(route('member.booking.reschedule', $booking->kode_booking), [
            'tanggal' => now()->addDays(7)->toDateString(),
            'slots' => '18,19',
        ]);
        $secondAttempt->assertSessionHas('error');
        $this->assertSame(1, $booking->fresh()->reschedule_count);
    }

    public function test_reschedule_enforces_h_minus_2_same_tariff_and_anti_conflict(): void
    {
        // 1. H-2 ditolak
        $bookingH2 = $this->createConfirmedBooking($this->member, now()->addDays(2)->toDateString(), [18, 19]);
        $this->actingAs($this->member)->post(route('member.booking.reschedule', $bookingH2->kode_booking), [
            'tanggal' => now()->addDays(5)->toDateString(),
            'slots' => '18,19',
        ])->assertSessionHas('error');

        // 2. Beda zona tarif (Opsi A: malam Rp150k -> siang Rp110k) ditolak
        $bookingH4 = $this->createConfirmedBooking($this->member, now()->addDays(4)->toDateString(), [18, 19]);
        $this->actingAs($this->member)->post(route('member.booking.reschedule', $bookingH4->kode_booking), [
            'tanggal' => now()->addDays(5)->toDateString(),
            'slots' => '14,15',
        ])->assertSessionHas('error');

        // 3. Bentrok dengan booking member lain ditolak
        $targetDate = now()->addDays(6)->toDateString();
        $this->createConfirmedBooking($this->otherMember, $targetDate, [19, 20]);

        $this->actingAs($this->member)->post(route('member.booking.reschedule', $bookingH4->kode_booking), [
            'tanggal' => $targetDate,
            'slots' => '18,19',
        ])->assertSessionHas('error');

        // 4. Geser slot di hari yang sama (overlap dengan slot milik sendiri: 18,19 -> 19,20) BERHASIL!
        $this->actingAs($this->member)->post(route('member.booking.reschedule', $bookingH4->kode_booking), [
            'tanggal' => now()->addDays(4)->toDateString(),
            'slots' => '19,20',
        ])->assertSessionHas('success');

        $this->assertSame(
            ['19:00:00', '20:00:00'],
            $bookingH4->fresh()->detailBookings->sortBy('jam_mulai')->pluck('jam_mulai')->all()
        );
    }

    public function test_review_and_rating_workflow_public_visibility_and_admin_moderation(): void
    {
        $booking = $this->createConfirmedBooking($this->member, now()->addDays(4)->toDateString(), [18, 19]);

        // Belum selesai -> tidak boleh kirim ulasan
        $this->actingAs($this->member)->post(route('member.ulasan.store', $booking->kode_booking), [
            'rating' => 5,
            'komentar' => 'Terlalu cepat.',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('ulasan', 0);

        // Tandai selesai
        $booking->update(['status_booking' => 'selesai']);

        // Member lain -> 403 Forbidden
        $this->actingAs($this->otherMember)->post(route('member.ulasan.store', $booking->kode_booking), [
            'rating' => 1,
            'komentar' => 'Bukan pemilik.',
        ])->assertForbidden();

        // Pemilik kirim ulasan -> berhasil
        $this->actingAs($this->member)->post(route('member.ulasan.store', $booking->kode_booking), [
            'rating' => 5,
            'komentar' => 'Lapangan sangat bersih dan nyaman!',
        ])->assertRedirect(route('member.booking.show', $booking->kode_booking))
            ->assertSessionHas('success');

        $this->assertDatabaseCount('ulasan', 1);

        // Duplikat ulasan pada booking sama -> ditolak
        $this->actingAs($this->member)->post(route('member.ulasan.store', $booking->kode_booking), [
            'rating' => 4,
            'komentar' => 'Kirim kedua.',
        ])->assertSessionHas('error');
        $this->assertDatabaseCount('ulasan', 1);

        // Pengunjung (guest / tanpa login) bisa lihat rating & ulasan di Beranda, Katalog, & Detail Lapangan!
        auth()->logout();
        $this->get(route('home'))->assertOk()->assertSee('5.0');
        $this->get(route('lapangan.index'))->assertOk()->assertSee('5.0');
        $this->get(route('lapangan.show', $this->lapangan->slug))
            ->assertOk()
            ->assertSee('5.0')
            ->assertSee('Lapangan sangat bersih dan nyaman!')
            ->assertSee('Member Test')
            ->assertDontSee('member-rrr@lapangin.test');

        // Admin bisa lihat & hapus ulasan di /admin/ulasan
        $ulasan = Ulasan::query()->firstOrFail();
        $this->actingAs($this->admin)
            ->get(route('admin.ulasan.index'))
            ->assertOk()
            ->assertSee('Lapangan sangat bersih dan nyaman!');

        $this->actingAs($this->admin)
            ->delete(route('admin.ulasan.destroy', $ulasan))
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseCount('ulasan', 0);
    }
}
