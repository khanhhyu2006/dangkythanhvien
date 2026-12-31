<?php

namespace App\Mail;

use App\Models\Registration;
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
        $title = $this->registration->campaign->title;
        $code = $this->registration->reg_code;
        $prefix = $this->registration->status === 'approved'
            ? 'Hồ sơ đã được duyệt: '
            : 'Thông báo kết quả đăng ký: ';

        return new Envelope(
            subject: $prefix.$title.' ['.$code.']',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.registration-status-changed',
        );
    }
}
