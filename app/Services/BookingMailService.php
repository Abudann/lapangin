<?php

namespace App\Services;

use App\Mail\BookingNotificationMail;
use App\Models\Booking;
use App\Models\DetailBooking;
use App\Models\Refund;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Throwable;

/**
 * Mengelola pengiriman notifikasi email resmi LapangIn ke Gmail / email Member
 * secara aman (fail-safe: kegagalan SMTP tidak pernah mematahkan transaksi utama).
 */
class BookingMailService
{
    /**
     * Domain contoh RFC-2606 / akun demo lokal yang dilewati saat mailer produksi SMTP aktif
     * agar tidak menyebabkan bounce atau spam di Gmail pengirim.
     */
    private const RESERVED_DEMO_SUFFIXES = [
        '.test',
        '.example',
        '.invalid',
        '.localhost',
    ];

    private const RESERVED_DEMO_DOMAINS = [
        'example.com',
        'example.org',
        'example.net',
    ];

    /**
     * Kirim notifikasi saat booking berstatus 'selesai' — baik selesai otomatis (khusus Lunas)
     * maupun ditandai selesai manual oleh Admin (mis. setelah pelunasan DP 50% di lokasi).
     */
    public function sendBookingCompleted(Booking $booking, bool $isAutoCompleted = false): bool
    {
        $booking->loadMissing(['member', 'detailBookings.lapangan', 'pembayaran']);
        $member = $booking->member;
        if (! $member || ! $this->canDeliverTo($member->email)) {
            return false;
        }

        $lapanganNama = $this->resolveLapanganName($booking);
        $jadwal = $this->formatSchedule($booking);
        $metodeSelesai = $isAutoCompleted
            ? 'Selesai otomatis oleh sistem (pembayaran Lunas & jam main telah berakhir)'
            : 'Ditandai selesai oleh Admin arena';

        $intro = $isAutoCompleted
            ? "Terima kasih telah bermain di {$lapanganNama}! Seluruh sesi bermain untuk booking {$booking->kode_booking} telah selesai dan status pesanan Anda otomatis diperbarui menjadi Selesai."
            : "Terima kasih telah bermain di {$lapanganNama}! Admin kami telah menandai sesi booking {$booking->kode_booking} sebagai Selesai.";

        $mail = new BookingNotificationMail(
            eventType: 'booking_completed',
            subjectLine: "[LapangIn] Sesi Bermain Selesai — {$booking->kode_booking} (Yuk Beri Ulasan!)",
            badgeLabel: $isAutoCompleted ? 'Selesai Otomatis' : 'Sesi Selesai',
            badgeTone: 'emerald',
            headline: 'Terima kasih sudah bermain bersama LapangIn!',
            memberName: $member->nama,
            introText: $intro,
            details: [
                ['label' => 'Kode Booking', 'value' => $booking->kode_booking],
                ['label' => 'Lapangan', 'value' => $lapanganNama],
                ['label' => 'Jadwal Bermain', 'value' => $jadwal],
                ['label' => 'Total Biaya', 'value' => $this->formatRupiah((float) $booking->total_bayar)],
                ['label' => 'Keterangan', 'value' => $metodeSelesai],
            ],
            ctaLabel: 'Beri Rating & Ulasan Lapangan',
            ctaUrl: route('member.booking.show', $booking->kode_booking) . '#ulasan',
            kodeBooking: $booking->kode_booking,
            highlightTitle: 'Bagikan pengalaman bermain Anda',
            highlightBody: 'Klik tombol di bawah untuk memberikan rating bintang (1–5) dan ulasan singkat agar membantu pemain lain memilih lapangan terbaik.',
            highlightTone: 'emerald',
            secondaryLabel: 'Lacak status ' . $booking->kode_booking,
            secondaryUrl: route('booking.track', ['kode' => $booking->kode_booking]),
        );

        return $this->safeSend($member->email, $mail, [
            'event' => 'booking_completed',
            'kode_booking' => $booking->kode_booking,
            'auto' => $isAutoCompleted,
        ]);
    }

    /**
     * Kirim notifikasi hasil verifikasi pembayaran oleh Admin (Diterima / Ditolak).
     */
    public function sendPaymentVerified(Booking $booking, string $keputusan, ?string $catatanAdmin = null): bool
    {
        $booking->loadMissing(['member', 'detailBookings.lapangan', 'pembayaran.metode']);
        $member = $booking->member;
        if (! $member || ! $this->canDeliverTo($member->email)) {
            return false;
        }

        $lapanganNama = $this->resolveLapanganName($booking);
        $jadwal = $this->formatSchedule($booking);
        $pembayaran = $booking->pembayaran;
        $jenisBayar = $pembayaran?->jenis_bayar === 'dp' ? 'DP 50%' : 'Lunas (100%)';
        $nominalBayar = $this->formatRupiah((float) ($pembayaran?->jumlah_bayar ?? $booking->total_bayar));

        if ($keputusan === 'diterima') {
            $isDp = $pembayaran?->jenis_bayar === 'dp';
            $sisaDp = max(0.0, (float) $booking->total_bayar - (float) ($pembayaran?->jumlah_bayar ?? 0));

            $mail = new BookingNotificationMail(
                eventType: 'payment_approved',
                subjectLine: "[LapangIn] Pembayaran Diterima & Terkonfirmasi — {$booking->kode_booking}",
                badgeLabel: 'Terkonfirmasi',
                badgeTone: 'emerald',
                headline: 'Pembayaran Anda telah diverifikasi!',
                memberName: $member->nama,
                introText: "Kabar baik! Bukti pembayaran untuk booking {$booking->kode_booking} di {$lapanganNama} telah diterima oleh Admin. Jadwal bermain Anda resmi terkonfirmasi.",
                details: [
                    ['label' => 'Kode Booking', 'value' => $booking->kode_booking],
                    ['label' => 'Lapangan', 'value' => $lapanganNama],
                    ['label' => 'Jadwal Bermain', 'value' => $jadwal],
                    ['label' => 'Skema & Nominal', 'value' => "{$jenisBayar} · {$nominalBayar}"],
                    ['label' => 'Metode Bayar', 'value' => $pembayaran?->metode?->nama_metode ?? 'Transfer'],
                ],
                ctaLabel: 'Lihat Detail & Unduh Bukti PDF',
                ctaUrl: route('member.booking.show', $booking->kode_booking),
                kodeBooking: $booking->kode_booking,
                highlightTitle: $isDp ? 'Pengingat Pelunasan DP 50%' : 'Bukti Booking PDF Siap Diunduh',
                highlightBody: $isDp
                    ? 'Anda memilih skema DP 50%. Mohon lunasi sisa pembayaran sebesar ' . $this->formatRupiah($sisaDp) . ' di lokasi arena sebelum sesi bermain dimulai.'
                    : 'Pembayaran Anda sudah Lunas 100%. Silakan unduh Bukti Booking Resmi (PDF) untuk ditunjukkan kepada petugas saat tiba di arena.',
                highlightTone: $isDp ? 'amber' : 'emerald',
                secondaryLabel: 'Lacak status ' . $booking->kode_booking,
                secondaryUrl: route('booking.track', ['kode' => $booking->kode_booking]),
            );
        } else {
            $alasan = trim((string) $catatanAdmin) !== ''
                ? trim((string) $catatanAdmin)
                : 'Bukti transfer belum dapat diverifikasi oleh Admin.';

            $mail = new BookingNotificationMail(
                eventType: 'payment_rejected',
                subjectLine: "[LapangIn] Bukti Pembayaran Ditolak — {$booking->kode_booking}",
                badgeLabel: 'Perlu Unggah Ulang',
                badgeTone: 'rose',
                headline: 'Bukti pembayaran Anda belum dapat disetujui',
                memberName: $member->nama,
                introText: "Admin telah meninjau bukti pembayaran untuk booking {$booking->kode_booking} di {$lapanganNama}, namun pembayaran belum dapat disetujui. Silakan periksa catatan di bawah dan unggah ulang bukti transfer yang valid.",
                details: [
                    ['label' => 'Kode Booking', 'value' => $booking->kode_booking],
                    ['label' => 'Lapangan', 'value' => $lapanganNama],
                    ['label' => 'Jadwal Bermain', 'value' => $jadwal],
                    ['label' => 'Total Tagihan', 'value' => $this->formatRupiah((float) $booking->total_bayar)],
                ],
                ctaLabel: 'Unggah Ulang Bukti Pembayaran',
                ctaUrl: route('member.booking.show', $booking->kode_booking),
                kodeBooking: $booking->kode_booking,
                highlightTitle: 'Catatan Penolakan dari Admin',
                highlightBody: $alasan,
                highlightTone: 'rose',
                secondaryLabel: 'Lacak status ' . $booking->kode_booking,
                secondaryUrl: route('booking.track', ['kode' => $booking->kode_booking]),
            );
        }

        return $this->safeSend($member->email, $mail, [
            'event' => $mail->eventType,
            'kode_booking' => $booking->kode_booking,
        ]);
    }

    /**
     * Kirim notifikasi ketika perubahan jadwal (reschedule) booking Member berhasil disimpan.
     */
    public function sendBookingRescheduled(Booking $booking, string $jadwalSebelumnya): bool
    {
        $booking->loadMissing(['member', 'detailBookings.lapangan']);
        $member = $booking->member;
        if (! $member || ! $this->canDeliverTo($member->email)) {
            return false;
        }

        $lapanganNama = $this->resolveLapanganName($booking);
        $jadwalBaru = $this->formatSchedule($booking);

        $mail = new BookingNotificationMail(
            eventType: 'booking_rescheduled',
            subjectLine: "[LapangIn] Perubahan Jadwal Berhasil — {$booking->kode_booking}",
            badgeLabel: 'Jadwal Diperbarui',
            badgeTone: 'emerald',
            headline: 'Perubahan jadwal bermain Anda berhasil disimpan',
            memberName: $member->nama,
            introText: "Permintaan perubahan jadwal (reschedule) untuk booking {$booking->kode_booking} di {$lapanganNama} telah berhasil diproses. Slot lama otomatis dilepaskan dan jadwal baru Anda telah dikunci.",
            details: [
                ['label' => 'Kode Booking', 'value' => $booking->kode_booking],
                ['label' => 'Lapangan', 'value' => $lapanganNama],
                ['label' => 'Jadwal Sebelumnya', 'value' => $jadwalSebelumnya],
                ['label' => 'Jadwal Baru', 'value' => $jadwalBaru],
                ['label' => 'Total Biaya', 'value' => $this->formatRupiah((float) $booking->total_bayar) . ' (tetap)'],
            ],
            ctaLabel: 'Lihat Detail & Unduh PDF Terbaru',
            ctaUrl: route('member.booking.show', $booking->kode_booking),
            kodeBooking: $booking->kode_booking,
            highlightTitle: 'Informasi Kuota Reschedule',
            highlightBody: 'Kuota perubahan jadwal (maksimal 1 kali per booking) telah digunakan. Silakan unduh ulang Bukti Booking PDF terbaru Anda sebelum datang ke arena.',
            highlightTone: 'emerald',
            secondaryLabel: 'Lacak status ' . $booking->kode_booking,
            secondaryUrl: route('booking.track', ['kode' => $booking->kode_booking]),
        );

        return $this->safeSend($member->email, $mail, [
            'event' => 'booking_rescheduled',
            'kode_booking' => $booking->kode_booking,
        ]);
    }

    /**
     * Kirim notifikasi keputusan refund dari Admin (Disetujui / Ditolak).
     */
    public function sendRefundProcessed(Booking $booking, Refund $refund, string $keputusan): bool
    {
        $booking->loadMissing(['member', 'detailBookings.lapangan']);
        $member = $booking->member;
        if (! $member || ! $this->canDeliverTo($member->email)) {
            return false;
        }

        $lapanganNama = $this->resolveLapanganName($booking);
        $jadwal = $this->formatSchedule($booking);
        $nominalRefund = $this->formatRupiah((float) $refund->nominal_refund);
        $rekeningTujuan = "{$refund->bank_tujuan} · {$refund->nomor_rekening} (a.n. {$refund->atas_nama})";
        $catatan = trim((string) ($refund->catatan_admin ?? ''));

        if ($keputusan === 'disetujui') {
            $mail = new BookingNotificationMail(
                eventType: 'refund_approved',
                subjectLine: "[LapangIn] Pengajuan Refund Disetujui — {$booking->kode_booking}",
                badgeLabel: 'Refund Disetujui',
                badgeTone: 'emerald',
                headline: 'Pengajuan refund Anda telah disetujui',
                memberName: $member->nama,
                introText: "Pengajuan pengembalian dana (refund) untuk booking {$booking->kode_booking} di {$lapanganNama} telah disetujui oleh Admin. Status booking otomatis dibatalkan dan jadwal slot telah dilepas kembali.",
                details: [
                    ['label' => 'Kode Booking', 'value' => $booking->kode_booking],
                    ['label' => 'Lapangan', 'value' => $lapanganNama],
                    ['label' => 'Jadwal Dibatalkan', 'value' => $jadwal],
                    ['label' => 'Nominal Refund', 'value' => $nominalRefund],
                    ['label' => 'Rekening Tujuan', 'value' => $rekeningTujuan],
                ],
                ctaLabel: 'Lihat Detail & Status Refund',
                ctaUrl: route('member.booking.show', $booking->kode_booking),
                kodeBooking: $booking->kode_booking,
                highlightTitle: $catatan !== '' ? 'Catatan dari Admin' : 'Dana Pengembalian Diproses',
                highlightBody: $catatan !== ''
                    ? $catatan
                    : 'Pengembalian dana sebesar 100% dari nominal terbayar diproses ke rekening tujuan di atas. Anda dapat melihat bukti transfer balik (jika dilampirkan) pada halaman detail booking.',
                highlightTone: 'emerald',
                secondaryLabel: 'Lacak status ' . $booking->kode_booking,
                secondaryUrl: route('booking.track', ['kode' => $booking->kode_booking]),
            );
        } else {
            $alasanTolak = $catatan !== '' ? $catatan : 'Pengajuan refund tidak dapat disetujui oleh Admin.';

            $mail = new BookingNotificationMail(
                eventType: 'refund_rejected',
                subjectLine: "[LapangIn] Pengajuan Refund Ditolak — {$booking->kode_booking}",
                badgeLabel: 'Refund Ditolak',
                badgeTone: 'rose',
                headline: 'Pengajuan refund Anda belum dapat disetujui',
                memberName: $member->nama,
                introText: "Admin telah meninjau pengajuan refund untuk booking {$booking->kode_booking} di {$lapanganNama}, namun belum dapat menyetujuinya. Jadwal booking Anda tetap berstatus Terkonfirmasi.",
                details: [
                    ['label' => 'Kode Booking', 'value' => $booking->kode_booking],
                    ['label' => 'Lapangan', 'value' => $lapanganNama],
                    ['label' => 'Jadwal Aktif', 'value' => $jadwal],
                    ['label' => 'Nominal Diajukan', 'value' => $nominalRefund],
                ],
                ctaLabel: 'Lihat Detail Booking',
                ctaUrl: route('member.booking.show', $booking->kode_booking),
                kodeBooking: $booking->kode_booking,
                highlightTitle: 'Alasan Penolakan Refund dari Admin',
                highlightBody: $alasanTolak . ' Selama jadwal masih sebelum batas H-2, Anda dapat memperbaiki data dan mengajukan ulang refund melalui halaman detail booking.',
                highlightTone: 'rose',
                secondaryLabel: 'Lacak status ' . $booking->kode_booking,
                secondaryUrl: route('booking.track', ['kode' => $booking->kode_booking]),
            );
        }

        return $this->safeSend($member->email, $mail, [
            'event' => $mail->eventType,
            'kode_booking' => $booking->kode_booking,
        ]);
    }

    /**
     * Memastikan alamat email valid dan aman untuk dikirim sesuai mailer aktif.
     */
    private function canDeliverTo(?string $email): bool
    {
        $clean = strtolower(trim((string) $email));
        if ($clean === '' || filter_var($clean, FILTER_VALIDATE_EMAIL) === false) {
            return false;
        }

        // Di mode PHPUnit (Mail::fake / array) atau mode log lokal, semua email valid tetap diproses
        if (Mail::getFacadeRoot() instanceof MailFake) {
            return true;
        }

        $mailer = (string) config('mail.default', 'log');
        if (in_array($mailer, ['array', 'log'], true)) {
            return true;
        }

        // Jika mailer SMTP dipakai untuk Gmail tanpa kredensial, hentikan rapi agar tidak hang
        if ($mailer === 'smtp') {
            $host = strtolower((string) config('mail.mailers.smtp.host', ''));
            $username = (string) config('mail.mailers.smtp.username', '');
            $password = (string) config('mail.mailers.smtp.password', '');
            if (str_contains($host, 'gmail.com') && ($username === '' || $password === '')) {
                Log::warning('SMTP Gmail aktif namun MAIL_USERNAME atau MAIL_PASSWORD belum diisi; pengiriman email dilewati.');

                return false;
            }
        }

        // Lewati domain demo non-routable (*.test, example.com) saat SMTP sungguhan aktif agar Gmail tidak bounce
        $domain = substr(strrchr($clean, '@') ?: '', 1);
        if (in_array($domain, self::RESERVED_DEMO_DOMAINS, true)) {
            Log::info('Melewati pengiriman SMTP ke domain demo/contoh.', ['domain' => $domain]);

            return false;
        }

        foreach (self::RESERVED_DEMO_SUFFIXES as $suffix) {
            if (str_ends_with($domain, $suffix)) {
                Log::info('Melewati pengiriman SMTP ke domain demo lokal.', ['domain' => $domain]);

                return false;
            }
        }

        return true;
    }

    /**
     * Pembungkus pengiriman email fail-safe agar kegagalan jaringan/SMTP tidak pernah mengganggu proses bisnis.
     *
     * @param  array<string, mixed>  $context
     */
    private function safeSend(string $recipient, BookingNotificationMail $mail, array $context): bool
    {
        try {
            Mail::to($recipient)->send($mail);

            return true;
        } catch (Throwable $e) {
            Log::warning('Gagal mengirim email notifikasi LapangIn.', array_merge($context, [
                'mailer' => config('mail.default'),
                'error' => $e->getMessage(),
            ]));

            return false;
        }
    }

    private function resolveLapanganName(Booking $booking): string
    {
        return $booking->detailBookings->first()?->lapangan?->nama_lapangan ?? 'Lapangan Olahraga LapangIn';
    }

    private function formatSchedule(Booking $booking): string
    {
        $details = $booking->detailBookings->sortBy('jam_mulai')->values();
        $first = $details->first();
        if (! $first || ! $first->tanggal_main) {
            return '—';
        }

        $tanggal = $first->tanggal_main->locale('id')->translatedFormat('d M Y');
        $slots = $details
            ->map(fn (DetailBooking $d) => substr((string) $d->jam_mulai, 0, 5) . '–' . substr((string) $d->jam_selesai, 0, 5))
            ->implode(', ');

        return "{$tanggal} · {$slots} WIB ({$details->count()} jam)";
    }

    private function formatRupiah(float $nominal): string
    {
        return 'Rp ' . number_format($nominal, 0, ',', '.');
    }
}
