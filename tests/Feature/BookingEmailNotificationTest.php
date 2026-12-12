<?php

namespace Tests\Feature;

use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\KategoriOlahraga;
use App\Models\Lapangan;
use App\Models\MetodePembayaran;
use App\Models\Pembayaran;
use App\Models\User;
use App\Services\BookingService;
use App\Services\PaymentService;
use App\Services\RefundService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class BookingEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $member;

    private Lapangan $lapangan;

    private MetodePembayaran $metode;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'nama' => 'Admin Arena',
            'email' => 'admin@lapangin.test',
            'password' => Hash::make('Password123!'),
            'no_telp' => '081200000001',
            'role' => 'admin',
            'kode_admin' => 'ADM-01',
        ]);

        $this->member = User::create([
            'nama' => 'Budi Santoso',
            'email' => 'budi.santoso@gmail.com',
            'password' => Hash::make('Password123!'),
            'no_telp' => '081200000002',
            'role' => 'member',
        ]);

        $kategori = KategoriOlahraga::create([
            'nama_kategori' => 'Badminton',
            'slug' => 'badminton',
            'ikon' => 'badminton',
        ]);

        $this->lapangan = Lapangan::create([
            'kategori_id' => $kategori->id,
            'nama_lapangan' => 'Badminton Court 1',
            'slug' => 'badminton-court-1',
            'lokasi' => 'Hall A Lantai 1',
            'harga_siang' => 50000,
            'harga_malam' => 75000,
            'status_aktif' => true,
        ]);

        $this->metode = MetodePembayaran::create([
            'nama_metode' => 'Transfer BCA',
            'nomor_rekening' => '1234567890',
            'atas_nama' => 'PT LapangIn Arena',
            'status_aktif' => true,
        ]);
    }

    private function createBookingWithPayment(
        string $kode,
        string $statusBooking,
        string $tanggalMain,
        string $jamMulai = '18:00:00',
        string $jamSelesai = '19:00:00',
        string $jenisBayar = 'lunas',
        string $statusVerifikasi = 'diterima',
        float $totalBayar = 75000,
    ): Booking {
        $booking = Booking::create([
            'kode_booking' => $kode,
            'member_id' => $this->member->id,
            'tanggal_booking' => now()->toDateString(),
            'total_biaya' => $totalBayar,
            'potongan_diskon' => 0,
            'total_bayar' => $totalBayar,
            'status_booking' => $statusBooking,
            'batas_bayar' => now()->addHour(),
        ]);

        DetailBooking::create([
            'booking_id' => $booking->id,
            'lapangan_id' => $this->lapangan->id,
            'tanggal_main' => $tanggalMain,
            'jam_mulai' => $jamMulai,
            'jam_selesai' => $jamSelesai,
            'durasi_jam' => 1,
            'subtotal' => $totalBayar,
        ]);

        Pembayaran::create([
            'booking_id' => $booking->id,
            'metode_id' => $this->metode->id,
            'admin_id' => $statusVerifikasi === 'menunggu' ? null : $this->admin->id,
            'jenis_bayar' => $jenisBayar,
            'jumlah_bayar' => $jenisBayar === 'dp' ? $totalBayar * 0.5 : $totalBayar,
            'bukti_transfer' => 'bukti-transfer/dummy.jpg',
            'tanggal_bayar' => now(),
            'status_verifikasi' => $statusVerifikasi,
        ]);

        return $booking->fresh(['member', 'detailBookings.lapangan', 'pembayaran.metode']);
    }

    public function test_admin_marking_booking_completed_sends_gmail_notification_with_review_link(): void
    {
        Mail::fake();

        $booking = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0001',
            statusBooking: 'terkonfirmasi',
            tanggalMain: now()->subDay()->toDateString(),
            jenisBayar: 'dp',
        );

        $response = $this->actingAs($this->admin)
            ->patch(route('admin.booking.complete', $booking));

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $booking->refresh();
        $this->assertSame('selesai', $booking->status_booking);
        $this->assertNotNull($booking->email_selesai_sent_at);

        Mail::assertSent(BookingNotificationMail::class, 1);
        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) use ($booking) {
            $mail->assertSeeInHtml('BK-MAIL-0001');
            $mail->assertSeeInHtml('Beri Rating & Ulasan Lapangan');
            $mail->assertSeeInHtml('Ditandai selesai oleh Admin arena');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'booking_completed'
                && str_contains($mail->ctaUrl, route('member.booking.show', $booking->kode_booking) . '#ulasan');
        });
    }

    public function test_auto_complete_lunas_booking_sends_single_email_without_duplicates(): void
    {
        Mail::fake();

        $lunasPast = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0002',
            statusBooking: 'terkonfirmasi',
            tanggalMain: now()->subDay()->toDateString(),
            jenisBayar: 'lunas',
        );

        $dpPast = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0003',
            statusBooking: 'terkonfirmasi',
            tanggalMain: now()->subDay()->toDateString(),
            jamMulai: '19:00:00',
            jamSelesai: '20:00:00',
            jenisBayar: 'dp',
        );

        $bookingService = app(BookingService::class);
        $firstCount = $bookingService->completeFinishedLunasBookings();
        $secondCount = $bookingService->completeFinishedLunasBookings();

        $this->assertSame(1, $firstCount);
        $this->assertSame(0, $secondCount);
        $this->assertSame('selesai', $lunasPast->fresh()->status_booking);
        $this->assertNotNull($lunasPast->fresh()->email_selesai_sent_at);
        $this->assertSame('terkonfirmasi', $dpPast->fresh()->status_booking);
        $this->assertNull($dpPast->fresh()->email_selesai_sent_at);

        Mail::assertSent(BookingNotificationMail::class, 1);
        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            $mail->assertSeeInHtml('BK-MAIL-0002');
            $mail->assertSeeInHtml('Selesai Otomatis');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'booking_completed'
                && $mail->kodeBooking === 'BK-MAIL-0002';
        });
    }

    public function test_payment_verification_approved_and_rejected_send_respective_emails(): void
    {
        Mail::fake();

        $bookingApprove = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0004',
            statusBooking: 'menunggu_verifikasi',
            tanggalMain: now()->addDays(4)->toDateString(),
            jenisBayar: 'dp',
            statusVerifikasi: 'menunggu',
        );

        $bookingReject = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0005',
            statusBooking: 'menunggu_verifikasi',
            tanggalMain: now()->addDays(4)->toDateString(),
            jamMulai: '19:00:00',
            jamSelesai: '20:00:00',
            jenisBayar: 'lunas',
            statusVerifikasi: 'menunggu',
        );

        $paymentService = app(PaymentService::class);
        $paymentService->verifyPayment($bookingApprove->pembayaran, $this->admin, 'diterima');
        $paymentService->verifyPayment($bookingReject->pembayaran, $this->admin, 'ditolak', 'Nominal transfer kurang Rp 15.000');

        Mail::assertSent(BookingNotificationMail::class, 2);

        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            if ($mail->kodeBooking !== 'BK-MAIL-0004') {
                return false;
            }
            $mail->assertSeeInHtml('BK-MAIL-0004');
            $mail->assertSeeInHtml('Pengingat Pelunasan DP 50%');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'payment_approved';
        });

        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            if ($mail->kodeBooking !== 'BK-MAIL-0005') {
                return false;
            }
            $mail->assertSeeInHtml('BK-MAIL-0005');
            $mail->assertSeeInHtml('Nominal transfer kurang Rp 15.000');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'payment_rejected';
        });
    }

    public function test_reschedule_booking_sends_schedule_comparison_email(): void
    {
        Mail::fake();

        $oldDate = now()->addDays(5)->toDateString();
        $newDate = now()->addDays(6)->toDateString();

        $booking = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0006',
            statusBooking: 'terkonfirmasi',
            tanggalMain: $oldDate,
            jamMulai: '18:00:00',
            jamSelesai: '19:00:00',
            jenisBayar: 'lunas',
        );

        app(BookingService::class)->rescheduleBooking($booking, $this->member, $newDate, [19]);

        Mail::assertSent(BookingNotificationMail::class, 1);
        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            $mail->assertSeeInHtml('BK-MAIL-0006');
            $mail->assertSeeInHtml('Jadwal Sebelumnya');
            $mail->assertSeeInHtml('19:00–20:00 WIB');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'booking_rescheduled';
        });
    }

    public function test_refund_approved_and_rejected_send_respective_emails(): void
    {
        Mail::fake();
        Storage::fake('public');

        $bookingApprove = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0007',
            statusBooking: 'terkonfirmasi',
            tanggalMain: now()->addDays(5)->toDateString(),
            jenisBayar: 'lunas',
        );

        $bookingReject = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0008',
            statusBooking: 'terkonfirmasi',
            tanggalMain: now()->addDays(5)->toDateString(),
            jamMulai: '20:00:00',
            jamSelesai: '21:00:00',
            jenisBayar: 'dp',
        );

        $refundService = app(RefundService::class);
        $refund1 = $refundService->requestRefund($bookingApprove, $this->member, 'BCA', '8899001122', 'Budi Santoso', 'Ada urusan mendadak');
        $refund2 = $refundService->requestRefund($bookingReject, $this->member, 'BRI', '1122334455', 'Budi Santoso', 'Salah pilih jam');

        $refundService->processRefund(
            $refund1,
            $this->admin,
            'disetujui',
            'Dana sudah ditransfer balik.',
            UploadedFile::fake()->image('bukti-refund.jpg')
        );
        $refundService->processRefund(
            $refund2,
            $this->admin,
            'ditolak',
            'Nomor rekening BRI tidak sesuai nama pemilik.'
        );

        Mail::assertSent(BookingNotificationMail::class, 2);

        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            if ($mail->kodeBooking !== 'BK-MAIL-0007') {
                return false;
            }
            $mail->assertSeeInHtml('BK-MAIL-0007');
            $mail->assertSeeInHtml('8899001122');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'refund_approved';
        });

        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            if ($mail->kodeBooking !== 'BK-MAIL-0008') {
                return false;
            }
            $mail->assertSeeInHtml('BK-MAIL-0008');
            $mail->assertSeeInHtml('Nomor rekening BRI tidak sesuai nama pemilik.');

            return $mail->hasTo($this->member->email)
                && $mail->eventType === 'refund_rejected';
        });
    }

    public function test_smtp_transport_failure_never_breaks_booking_completion_flow(): void
    {
        Mail::shouldReceive('to')
            ->once()
            ->with($this->member->email)
            ->andThrow(new RuntimeException('Simulated SMTP connection refused'));

        $booking = $this->createBookingWithPayment(
            kode: 'BK-MAIL-0009',
            statusBooking: 'terkonfirmasi',
            tanggalMain: now()->subDay()->toDateString(),
            jenisBayar: 'dp',
        );

        $completed = app(BookingService::class)->markAsCompleted($booking);

        $this->assertSame('selesai', $completed->status_booking);
        $this->assertNotNull($completed->email_selesai_sent_at);
    }

    public function test_artisan_test_mail_command_sends_sample_notification(): void
    {
        Mail::fake();

        $this->artisan('lapangin:test-mail', ['email' => 'abudan.test@gmail.com'])
            ->assertExitCode(0);

        Mail::assertSent(BookingNotificationMail::class, function (BookingNotificationMail $mail) {
            return $mail->hasTo('abudan.test@gmail.com')
                && $mail->kodeBooking === 'BK-TEST-MAIL';
        });
    }
}
