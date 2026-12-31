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

class RegistrationStatusChangedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        $settings = MailSettingsService::all();
        $template = $this->registration->status === 'approved'
            ? (string) $settings['mail_status_approved_subject']
            : (string) $settings['mail_status_rejected_subject'];

        $subject = MailSettingsService::renderPlaceholders($template, $this->registration);

        return new Envelope(
            subject: $subject !== '' ? $subject : (($this->registration->status === 'approved' ? 'Hồ sơ đã được duyệt: ' : 'Thông báo kết quả đăng ký: ').$this->registration->campaign->title.' ['.$this->registration->reg_code.']'),
        );
    }

    public function content(): Content
    {
        $settings = MailSettingsService::all();
        $headerTemplate = $this->registration->status === 'approved'
            ? (string) $settings['mail_status_approved_header']
            : (string) $settings['mail_status_rejected_header'];

        return new Content(
            view: 'emails.registration-status-changed',
            with: [
                'headerTitle' => MailSettingsService::renderPlaceholders($headerTemplate, $this->registration),
                'bodyText' => MailSettingsService::renderPlaceholders((string) $settings['mail_status_body'], $this->registration),
                'footerText' => MailSettingsService::renderPlaceholders((string) $settings['mail_status_footer'], $this->registration),
            ],
        );
    }
}
