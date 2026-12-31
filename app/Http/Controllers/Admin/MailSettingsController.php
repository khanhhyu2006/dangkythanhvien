<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\RegistrationSubmittedMail;
use App\Models\Campaign;
use App\Models\Registration;
use App\Services\MailSettingsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class MailSettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.mail-settings', [
            'settings' => MailSettingsService::all(),
            'hasPassword' => MailSettingsService::hasSavedPassword(),
            'submittedDefaults' => MailSettingsService::submittedDefaults(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'mail_mailer' => ['required', 'in:smtp,log'],
            'mail_send_mode' => ['required', 'in:sync,queue'],
            'mail_host' => ['required', 'string', 'max:255'],
            'mail_port' => ['required', 'integer', 'min:1', 'max:65535'],
            'mail_encryption' => ['nullable', 'in:tls,ssl,'],
            'mail_username' => ['nullable', 'string', 'max:255'],
            'mail_password' => ['nullable', 'string', 'max:255'],
            'clear_mail_password' => ['nullable', 'boolean'],
            'mail_from_address' => ['nullable', 'email', 'max:255'],
            'mail_from_name' => ['required', 'string', 'max:255'],
            'mail_submitted_enabled' => ['nullable', 'boolean'],
            'mail_submitted_subject' => ['required', 'string', 'max:255'],
            'mail_submitted_header_title' => ['required', 'string', 'max:255'],
            'mail_submitted_accent_color' => ['required', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'mail_submitted_greeting' => ['nullable', 'string', 'max:255'],
            'mail_submitted_intro' => ['nullable', 'string', 'max:2000'],
            'mail_submitted_show_lookup_button' => ['nullable', 'boolean'],
            'mail_submitted_show_pdf_button' => ['nullable', 'boolean'],
            'mail_submitted_footer' => ['nullable', 'string', 'max:1000'],
        ]);

        $payload = [
            'mail_mailer' => $validated['mail_mailer'],
            'mail_send_mode' => $validated['mail_send_mode'],
            'mail_host' => trim($validated['mail_host']),
            'mail_port' => (int) $validated['mail_port'],
            'mail_encryption' => (string) ($validated['mail_encryption'] ?? ''),
            'mail_username' => trim((string) ($validated['mail_username'] ?? '')),
            'mail_from_address' => trim((string) ($validated['mail_from_address'] ?? '')),
            'mail_from_name' => trim($validated['mail_from_name']),
            'mail_submitted_enabled' => $request->boolean('mail_submitted_enabled'),
            'mail_submitted_subject' => trim($validated['mail_submitted_subject']),
            'mail_submitted_header_title' => trim($validated['mail_submitted_header_title']),
            'mail_submitted_accent_color' => $validated['mail_submitted_accent_color'],
            'mail_submitted_greeting' => trim((string) ($validated['mail_submitted_greeting'] ?? '')),
            'mail_submitted_intro' => trim((string) ($validated['mail_submitted_intro'] ?? '')),
            'mail_submitted_show_lookup_button' => $request->boolean('mail_submitted_show_lookup_button'),
            'mail_submitted_show_pdf_button' => $request->boolean('mail_submitted_show_pdf_button'),
            'mail_submitted_footer' => trim((string) ($validated['mail_submitted_footer'] ?? '')),
        ];

        $newPassword = str_replace(' ', '', (string) ($validated['mail_password'] ?? ''));
        if ($request->boolean('clear_mail_password')) {
            $payload['mail_password'] = '';
        } elseif ($newPassword !== '') {
            $payload['mail_password'] = $newPassword;
        }

        MailSettingsService::saveMany($payload);

        return back()->with('success', 'Đã lưu cấu hình Gmail và mẫu thông báo đăng ký thành công.');
    }

    public function sendTest(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'test_email' => ['required', 'email', 'max:255'],
        ]);

        MailSettingsService::applyRuntimeConfig();

        $sampleCampaign = new Campaign([
            'title' => 'Sự kiện Chào mừng 2026 (Thử nghiệm)',
            'slug' => 'su-kien-thu-nghiem',
        ]);

        $sampleRegistration = new Registration([
            'full_name' => 'Nguyễn Văn An',
            'phone' => '0901234567',
            'email' => $validated['test_email'],
            'reg_code' => 'TEST-2026-001',
            'status' => 'pending',
        ]);
        $sampleRegistration->setRelation('campaign', $sampleCampaign);

        try {
            Mail::to($validated['test_email'])->sendNow(new RegistrationSubmittedMail($sampleRegistration));
        } catch (Throwable $exception) {
            report($exception);

            $rawMessage = $exception->getMessage();
            if (str_contains($rawMessage, '535') || str_contains($rawMessage, 'BadCredentials')) {
                return back()->with('error', 'Gmail từ chối đăng nhập (lỗi 535): Bạn cần dùng "Mật khẩu ứng dụng 16 ký tự" của Google (không dùng mật khẩu đăng nhập Gmail thông thường), và nhớ bấm "Lưu cài đặt Gmail & Nội dung Email" trước khi bấm Gửi thử.');
            }

            return back()->with('error', 'Không gửi được email thử: '.$rawMessage);
        }

        $modeLabel = (string) config('mail.default') === 'log'
            ? ' (Chế độ Log thử nghiệm: đã ghi vào storage/logs/laravel.log)'
            : '';

        return back()->with('success', 'Đã gửi email thử nghiệm tới '.$validated['test_email'].$modeLabel);
    }
}
