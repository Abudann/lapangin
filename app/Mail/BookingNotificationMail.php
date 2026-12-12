<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

/**
 * Mailable terpadu untuk seluruh notifikasi email status booking LapangIn kepada Member
 * (Booking Selesai otomatis/manual, Verifikasi Pembayaran, Reschedule, dan Keputusan Refund).
 */
class BookingNotificationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, value: string}>  $details
     */
    public function __construct(
        public readonly string $eventType,
        public readonly string $subjectLine,
        public readonly string $badgeLabel,
        public readonly string $badgeTone,
        public readonly string $headline,
        public readonly string $memberName,
        public readonly string $introText,
        public readonly array $details,
        public readonly string $ctaLabel,
        public readonly string $ctaUrl,
        public readonly ?string $kodeBooking = null,
        public readonly ?string $highlightTitle = null,
        public readonly ?string $highlightBody = null,
        public readonly string $highlightTone = 'emerald',
        public readonly ?string $secondaryLabel = null,
        public readonly ?string $secondaryUrl = null,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->subjectLine,
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.booking-notification',
        );
    }
}
