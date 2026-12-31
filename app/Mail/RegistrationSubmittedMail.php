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

class RegistrationSubmittedMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(public Registration $registration) {}

    public function envelope(): Envelope
    {
        $settings = MailSettingsService::all();
        $subject = MailSettingsService::renderPlaceholders(
            (string) $settings['mail_submitted_subject'],
            $this->registration
        );

        return new Envelope(
            subject: $subject !== '' ? $subject : 'Xác nhận đăng ký: '.$this->registration->campaign->title.' ['.$this->registration->reg_code.']',
        );
    }

    public function content(): Content
    {
        $settings = MailSettingsService::all();
        $accentColor = (string) ($settings['mail_submitted_accent_color'] ?? '#4f46e5');
        if (! preg_match('/^#[0-9a-fA-F]{6}$/', $accentColor)) {
            $accentColor = '#4f46e5';
        }

        return new Content(
            view: 'emails.registration-submitted',
            with: [
                'headerTitle' => MailSettingsService::renderPlaceholders((string) $settings['mail_submitted_header_title'], $this->registration),
                'accentColor' => $accentColor,
                'greetingText' => MailSettingsService::renderPlaceholders((string) $settings['mail_submitted_greeting'], $this->registration),
                'introText' => MailSettingsService::renderPlaceholders((string) $settings['mail_submitted_intro'], $this->registration),
                'footerText' => MailSettingsService::renderPlaceholders((string) $settings['mail_submitted_footer'], $this->registration),
                'showLookupButton' => (bool) $settings['mail_submitted_show_lookup_button'],
                'showPdfButton' => (bool) $settings['mail_submitted_show_pdf_button'],
            ],
        );
    }
}
