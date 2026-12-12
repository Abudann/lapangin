<?php

namespace App\Console\Commands;

use App\Mail\BookingNotificationMail;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Mengirim 1 email uji notifikasi LapangIn untuk memverifikasi konfigurasi Gmail SMTP
 * tanpa menampilkan kredensial sensitif di output terminal.
 */
class TestBookingMailCommand extends Command
{
    protected $signature = 'lapangin:test-mail {email : Alamat email tujuan pengujian (mis. akun@gmail.com)}';

    protected $description = 'Kirim email uji notifikasi booking selesai LapangIn untuk verifikasi SMTP Gmail';

    public function handle(): int
    {
        $email = trim((string) $this->argument('email'));
        if (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            $this->error("Alamat email '{$email}' tidak valid.");

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default', 'log');
        $host = (string) config('mail.mailers.smtp.host', '-');
        $port = (string) config('mail.mailers.smtp.port', '-');
        $from = (string) config('mail.from.address', '-');

        $this->line("Mailer aktif : {$mailer}");
        if ($mailer === 'smtp') {
            $this->line("SMTP tujuan  : {$host}:{$port}");
        }
        $this->line("Pengirim     : {$from}");
        $this->line("Penerima     : {$email}");

        $mail = new BookingNotificationMail(
            eventType: 'booking_completed',
            subjectLine: '[LapangIn] Uji Notifikasi Email — Sesi Bermain Selesai (BK-TEST-MAIL)',
            badgeLabel: 'Uji Notifikasi',
            badgeTone: 'emerald',
            headline: 'Koneksi email LapangIn berhasil aktif!',
            memberName: 'Pengguna LapangIn',
            introText: 'Ini adalah email pengujian untuk memastikan notifikasi status booking (Selesai Otomatis, Selesai Admin, Verifikasi Pembayaran, Reschedule, dan Refund) dapat diterima langsung di kotak masuk Gmail Anda.',
            details: [
                ['label' => 'Kode Booking', 'value' => 'BK-TEST-MAIL'],
                ['label' => 'Lapangan', 'value' => 'Badminton Court 1 (Contoh)'],
                ['label' => 'Jadwal Bermain', 'value' => now()->locale('id')->translatedFormat('d M Y') . ' · 19:00–20:00 WIB (1 jam)'],
                ['label' => 'Status', 'value' => 'Selesai (Pengujian SMTP)'],
            ],
            ctaLabel: 'Buka Aplikasi LapangIn',
            ctaUrl: (string) config('app.url', 'https://lapangin-three.vercel.app'),
            kodeBooking: 'BK-TEST-MAIL',
            highlightTitle: 'Konfigurasi Gmail SMTP Siap Dipakai',
            highlightBody: 'Jika Anda melihat email ini di inbox Gmail, maka seluruh notifikasi otomatis ke member sudah berjalan sempurna.',
            highlightTone: 'emerald',
        );

        try {
            Mail::to($email)->send($mail);
        } catch (Throwable $e) {
            $this->error('Pengiriman email gagal: ' . $e->getMessage());
            $this->warn('Periksa MAIL_MAILER=smtp, MAIL_HOST=smtp.gmail.com, MAIL_PORT=587, MAIL_USERNAME, dan 16-digit Google App Password pada MAIL_PASSWORD.');

            return self::FAILURE;
        }

        if ($mailer === 'log') {
            $this->warn('Email tercatat di storage/logs/laravel.log karena MAIL_MAILER masih bernilai "log".');
            $this->line('Ubah MAIL_MAILER=smtp dan isi kredensial Gmail App Password di .env untuk mengirim nyata ke inbox Gmail.');
        } else {
            $this->info("Berhasil! Email uji telah dikirim ke {$email}. Silakan cek Inbox (atau folder Spam/Promosi) Gmail Anda.");
        }

        return self::SUCCESS;
    }
}
