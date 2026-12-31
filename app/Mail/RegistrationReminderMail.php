<?php

namespace App\Mail;

use App\Models\Registration;
use App\Services\MailSettingsService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class RegistrationReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        $settings = MailSettingsService::all();
        $subject = MailSettingsService::renderPlaceholders((string) $settings['mail_reminder_subject'], $this->registration);

        return new Envelope(
            subject: $subject !== '' ? $subject : 'Nhắc lịch & Mã QR Check-in: '.$this->registration->campaign->title.' ['.$this->registration->reg_code.']',
        );
    }

    public function content(): Content
    {
        $settings = MailSettingsService::all();

        return new Content(
            view: 'emails.registration-reminder',
            with: [
                'headerTitle' => MailSettingsService::renderPlaceholders((string) $settings['mail_reminder_header'], $this->registration),
                'bodyText' => MailSettingsService::renderPlaceholders((string) $settings['mail_reminder_body'], $this->registration),
                'footerText' => MailSettingsService::renderPlaceholders((string) $settings['mail_reminder_footer'], $this->registration),
            ],
        );
    }
}
