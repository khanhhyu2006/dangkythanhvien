<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\Registration;
use Illuminate\Mail\Mailable;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MailSettingsService
{
    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'mail_mailer' => (string) config('mail.default', 'log'),
            'mail_send_mode' => 'queue',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => '',
            'mail_password' => '',
            'mail_from_address' => (string) config('mail.from.address', 'hello@example.com'),
            'mail_from_name' => (string) config('mail.from.name', config('app.name', 'Đăng ký thành viên')),
            'mail_submitted_enabled' => true,
            'mail_submitted_subject' => 'Xác nhận đăng ký: {campaign_title} [{reg_code}]',
            'mail_submitted_header_title' => 'Xác nhận đã nhận đăng ký',
            'mail_submitted_accent_color' => '#4f46e5',
            'mail_submitted_greeting' => 'Xin chào {full_name},',
            'mail_submitted_intro' => 'Hệ thống đã tiếp nhận hồ sơ đăng ký của bạn. Vui lòng lưu lại mã đăng ký dưới đây để tra cứu và check-in:',
            'mail_submitted_show_lookup_button' => true,
            'mail_submitted_show_pdf_button' => true,
            'mail_submitted_footer' => 'Nếu bạn không thực hiện đăng ký này, vui lòng bỏ qua email này.',
            'mail_status_enabled' => true,
            'mail_status_approved_subject' => 'Hồ sơ đã được duyệt: {campaign_title} [{reg_code}]',
            'mail_status_approved_header' => 'Hồ sơ của bạn đã được xác nhận',
            'mail_status_rejected_subject' => 'Thông báo kết quả đăng ký: {campaign_title} [{reg_code}]',
            'mail_status_rejected_header' => 'Thông báo kết quả đăng ký',
            'mail_status_body' => 'Hồ sơ đăng ký với mã {reg_code} đã được cập nhật sang trạng thái: {status}.',
            'mail_status_footer' => "Trân trọng,\nBan Tổ Chức",
            'mail_reminder_subject' => 'Nhắc lịch & Mã QR Check-in: {campaign_title} [{reg_code}]',
            'mail_reminder_header' => 'Nhắc lịch & Vé check-in',
            'mail_reminder_body' => 'Hồ sơ của bạn đã được xác nhận. Vui lòng mang theo mã đăng ký hoặc tải phiếu xác nhận có mã QR dưới đây để check-in nhanh khi tham gia:',
            'mail_reminder_footer' => "Trân trọng,\nBan Tổ Chức",
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function submittedDefaults(): array
    {
        $defaults = self::defaults();

        return [
            'mail_submitted_enabled' => $defaults['mail_submitted_enabled'],
            'mail_submitted_subject' => $defaults['mail_submitted_subject'],
            'mail_submitted_header_title' => $defaults['mail_submitted_header_title'],
            'mail_submitted_accent_color' => $defaults['mail_submitted_accent_color'],
            'mail_submitted_greeting' => $defaults['mail_submitted_greeting'],
            'mail_submitted_intro' => $defaults['mail_submitted_intro'],
            'mail_submitted_show_lookup_button' => $defaults['mail_submitted_show_lookup_button'],
            'mail_submitted_show_pdf_button' => $defaults['mail_submitted_show_pdf_button'],
            'mail_submitted_footer' => $defaults['mail_submitted_footer'],
            'mail_status_enabled' => $defaults['mail_status_enabled'],
            'mail_status_approved_subject' => $defaults['mail_status_approved_subject'],
            'mail_status_approved_header' => $defaults['mail_status_approved_header'],
            'mail_status_rejected_subject' => $defaults['mail_status_rejected_subject'],
            'mail_status_rejected_header' => $defaults['mail_status_rejected_header'],
            'mail_status_body' => $defaults['mail_status_body'],
            'mail_status_footer' => $defaults['mail_status_footer'],
            'mail_reminder_subject' => $defaults['mail_reminder_subject'],
            'mail_reminder_header' => $defaults['mail_reminder_header'],
            'mail_reminder_body' => $defaults['mail_reminder_body'],
            'mail_reminder_footer' => $defaults['mail_reminder_footer'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function all(): array
    {
        $settings = self::defaults();

        if (! self::hasTable()) {
            return $settings;
        }

        $rows = AppSetting::query()
            ->whereIn('key', array_keys($settings))
            ->get();

        foreach ($rows as $row) {
            $value = $row->value;

            if ($row->is_encrypted && is_string($value) && $value !== '') {
                try {
                    $value = Crypt::decryptString($value);
                } catch (Throwable) {
                    $value = '';
                }
            }

            if (in_array($row->key, ['mail_submitted_enabled', 'mail_submitted_show_lookup_button', 'mail_submitted_show_pdf_button', 'mail_status_enabled'], true)) {
                $settings[$row->key] = filter_var($value, FILTER_VALIDATE_BOOLEAN);
            } elseif ($row->key === 'mail_port') {
                $settings[$row->key] = (int) ($value ?: 587);
            } else {
                $settings[$row->key] = (string) ($value ?? '');
            }
        }

        return $settings;
    }

    public static function hasSavedPassword(): bool
    {
        if (! self::hasTable()) {
            return false;
        }

        $value = AppSetting::query()->where('key', 'mail_password')->value('value');

        return is_string($value) && $value !== '';
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public static function saveMany(array $values): void
    {
        foreach ($values as $key => $value) {
            $isEncrypted = $key === 'mail_password';

            if (is_bool($value)) {
                $storedValue = $value ? '1' : '0';
            } else {
                $storedValue = (string) ($value ?? '');
            }

            if ($isEncrypted && $storedValue !== '') {
                $storedValue = Crypt::encryptString($storedValue);
            }

            AppSetting::query()->updateOrCreate(
                ['key' => $key],
                [
                    'value' => $storedValue,
                    'is_encrypted' => $isEncrypted,
                ]
            );
        }

        self::applyRuntimeConfig();
    }

    public static function applyRuntimeConfig(): void
    {
        if (! self::hasTable()) {
            return;
        }

        $stored = AppSetting::query()
            ->whereIn('key', array_keys(self::defaults()))
            ->get()
            ->keyBy('key');

        if ($stored->isEmpty()) {
            return;
        }

        $settings = self::all();

        if ($stored->has('mail_mailer') && in_array($settings['mail_mailer'], ['smtp', 'log'], true)) {
            config(['mail.default' => $settings['mail_mailer']]);
        }

        if ($stored->has('mail_host') && $settings['mail_host'] !== '') {
            config(['mail.mailers.smtp.host' => $settings['mail_host']]);
        }

        if ($stored->has('mail_port')) {
            config(['mail.mailers.smtp.port' => (int) $settings['mail_port']]);
        }

        if ($stored->has('mail_encryption')) {
            $scheme = match ($settings['mail_encryption']) {
                'ssl' => 'smtps',
                'tls' => 'smtp',
                default => null,
            };
            config(['mail.mailers.smtp.scheme' => $scheme]);
        }

        if ($stored->has('mail_username')) {
            config(['mail.mailers.smtp.username' => $settings['mail_username'] !== '' ? $settings['mail_username'] : null]);
        }

        if ($stored->has('mail_password')) {
            config(['mail.mailers.smtp.password' => $settings['mail_password'] !== '' ? $settings['mail_password'] : null]);
        }

        $fromAddress = $settings['mail_from_address'] !== ''
            ? $settings['mail_from_address']
            : ($settings['mail_username'] !== '' ? $settings['mail_username'] : config('mail.from.address'));

        if ($stored->has('mail_from_address') || $stored->has('mail_username')) {
            config(['mail.from.address' => $fromAddress]);
        }

        if ($stored->has('mail_from_name') && $settings['mail_from_name'] !== '') {
            config(['mail.from.name' => $settings['mail_from_name']]);
        }

        Mail::purge('smtp');
    }

    public static function dispatch(string $email, Mailable $mailable): bool
    {
        $settings = self::all();

        if ($settings['mail_send_mode'] === 'sync') {
            self::applyRuntimeConfig();
            try {
                Mail::to($email)->sendNow($mailable);

                return true;
            } catch (Throwable $exception) {
                report($exception);

                return false;
            }
        }

        Mail::to($email)->queue($mailable);

        return true;
    }

    public static function renderPlaceholders(string $template, Registration $registration): string
    {
        $campaignTitle = (string) ($registration->campaign?->title ?? '');

        return strtr($template, [
            '{full_name}' => (string) $registration->full_name,
            '{reg_code}' => (string) $registration->reg_code,
            '{campaign_title}' => $campaignTitle,
            '{phone}' => (string) $registration->phone,
            '{status}' => $registration->statusLabel(),
        ]);
    }

    private static function hasTable(): bool
    {
        try {
            return Schema::hasTable('app_settings');
        } catch (Throwable) {
            return false;
        }
    }
}
