<?php

namespace Tests\Feature;

use App\Mail\RegistrationReminderMail;
use App\Mail\RegistrationStatusChangedMail;
use App\Mail\RegistrationSubmittedMail;
use App\Models\AppSetting;
use App\Models\Campaign;
use App\Models\Registration;
use App\Models\User;
use App\Services\MailSettingsService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class MailSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_access_mail_settings(): void
    {
        $this->get('/admin/mail-settings')->assertRedirect('/dang-nhap');
    }

    public function test_admin_can_update_gmail_smtp_and_submitted_template_settings(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);

        $response = $this->actingAs($admin)->patch('/admin/mail-settings', [
            'mail_mailer' => 'smtp',
            'mail_send_mode' => 'sync',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'ban.to.chuc@gmail.com',
            'mail_password' => 'abcd efgh ijkl mnop',
            'mail_from_address' => 'ban.to.chuc@gmail.com',
            'mail_from_name' => 'Ban Tổ Chức 2026',
            'mail_submitted_enabled' => '1',
            'mail_submitted_subject' => 'Chào {full_name} - Mã {reg_code}',
            'mail_submitted_header_title' => 'Đăng ký thành công!',
            'mail_submitted_accent_color' => '#059669',
            'mail_submitted_greeting' => 'Thân gửi {full_name},',
            'mail_submitted_intro' => 'Cảm ơn bạn đã đăng ký {campaign_title}. Mã của bạn là {reg_code}.',
            'mail_submitted_show_lookup_button' => '1',
            'mail_submitted_show_pdf_button' => '0',
            'mail_submitted_footer' => 'Liên hệ hỗ trợ: 0900 1234',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $storedPassword = AppSetting::query()->where('key', 'mail_password')->firstOrFail();
        $this->assertTrue($storedPassword->is_encrypted);
        $this->assertNotSame('abcdefghijklmnop', $storedPassword->value);

        $settings = MailSettingsService::all();
        $this->assertSame('smtp', $settings['mail_mailer']);
        $this->assertSame('sync', $settings['mail_send_mode']);
        $this->assertSame('abcdefghijklmnop', $settings['mail_password']);
        $this->assertSame('#059669', $settings['mail_submitted_accent_color']);
        $this->assertFalse($settings['mail_submitted_show_pdf_button']);

        // Saving again with empty password keeps existing password
        $this->actingAs($admin)->patch('/admin/mail-settings', [
            'mail_mailer' => 'smtp',
            'mail_send_mode' => 'sync',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_username' => 'ban.to.chuc@gmail.com',
            'mail_password' => '',
            'mail_from_address' => 'ban.to.chuc@gmail.com',
            'mail_from_name' => 'Ban Tổ Chức 2026',
            'mail_submitted_enabled' => '1',
            'mail_submitted_subject' => 'Chào {full_name} - Mã {reg_code}',
            'mail_submitted_header_title' => 'Đăng ký thành công!',
            'mail_submitted_accent_color' => '#059669',
            'mail_submitted_greeting' => 'Thân gửi {full_name},',
            'mail_submitted_intro' => 'Cảm ơn bạn đã đăng ký {campaign_title}.',
            'mail_submitted_footer' => 'Liên hệ hỗ trợ: 0900 1234',
        ])->assertRedirect();

        $this->assertSame('abcdefghijklmnop', MailSettingsService::all()['mail_password']);
    }

    public function test_submitted_mail_uses_custom_template_and_respects_toggle(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'super_admin']);
        $campaign = Campaign::create([
            'title' => 'Hội thao Mùa xuân',
            'slug' => 'hoi-thao-mua-xuan',
            'status' => 'open',
            'code_prefix' => 'HT',
            'created_by' => $admin->id,
        ]);

        MailSettingsService::saveMany([
            'mail_submitted_enabled' => true,
            'mail_submitted_subject' => 'Xác nhận riêng cho {full_name} [{reg_code}]',
            'mail_submitted_header_title' => 'Chào mừng tới {campaign_title}',
            'mail_submitted_greeting' => 'Xin chào bạn {full_name},',
            'mail_submitted_intro' => 'Số điện thoại: {phone} - Mã hồ sơ: {reg_code}',
            'mail_submitted_footer' => 'Hẹn gặp bạn tại sự kiện!',
            'mail_submitted_show_lookup_button' => true,
            'mail_submitted_show_pdf_button' => false,
        ]);

        $this->post('/dang-ky/'.$campaign->slug, [
            'full_name' => 'Trần Minh Tâm',
            'phone' => '0912345678',
            'email' => 'tam@example.com',
        ])->assertRedirect();

        $registration = Registration::query()->where('email', 'tam@example.com')->firstOrFail();

        $mailable = new RegistrationSubmittedMail($registration);
        $mailable->assertHasSubject('Xác nhận riêng cho Trần Minh Tâm ['.$registration->reg_code.']');
        $mailable->assertSeeInHtml('Chào mừng tới Hội thao Mùa xuân');
        $mailable->assertSeeInHtml('Số điện thoại: 0912345678 - Mã hồ sơ: '.$registration->reg_code);
        $mailable->assertSeeInHtml('Hẹn gặp bạn tại sự kiện!');
        $mailable->assertSeeInHtml('Tra cứu hồ sơ');
        $mailable->assertDontSeeInHtml('Tải phiếu PDF');

        // Turning off submitted email skips sending
        Mail::fake();
        MailSettingsService::saveMany(['mail_submitted_enabled' => false]);

        $this->post('/dang-ky/'.$campaign->slug, [
            'full_name' => 'Lê Thị Hoa',
            'phone' => '0987654321',
            'email' => 'hoa@example.com',
        ])->assertRedirect();

        Mail::assertNothingQueued();
        Mail::assertNothingSent();
    }

    public function test_admin_can_send_test_email_from_web_ui(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'super_admin']);

        $this->actingAs($admin)
            ->post('/admin/mail-settings/test', ['test_email' => 'tester@example.com'])
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertSent(RegistrationSubmittedMail::class, fn (RegistrationSubmittedMail $mail): bool => $mail->hasTo('tester@example.com'));
    }

    public function test_sync_mode_sends_submitted_approval_and_reminder_emails_immediately(): void
    {
        Mail::fake();
        $admin = User::factory()->create(['role' => 'super_admin']);
        $campaign = Campaign::create([
            'title' => 'Sự kiện Sync',
            'slug' => 'su-kien-sync',
            'status' => 'open',
            'code_prefix' => 'SY',
            'created_by' => $admin->id,
        ]);

        MailSettingsService::saveMany([
            'mail_send_mode' => 'sync',
            'mail_submitted_enabled' => true,
        ]);

        $this->post('/dang-ky/'.$campaign->slug, [
            'full_name' => 'Nguyễn Văn Bình',
            'phone' => '0909888777',
            'email' => 'binh@example.com',
        ])->assertRedirect();

        $registration = Registration::query()->where('email', 'binh@example.com')->firstOrFail();

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$registration->id.'/status', ['status' => 'approved'])
            ->assertRedirect();

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/registrations/remind')
            ->assertRedirect();

        Mail::assertSent(RegistrationSubmittedMail::class, fn (RegistrationSubmittedMail $mail): bool => $mail->hasTo('binh@example.com'));
        Mail::assertSent(RegistrationStatusChangedMail::class, fn (RegistrationStatusChangedMail $mail): bool => $mail->hasTo('binh@example.com'));
        Mail::assertSent(RegistrationReminderMail::class, fn (RegistrationReminderMail $mail): bool => $mail->hasTo('binh@example.com'));
    }

    public function test_admin_can_customize_status_and_reminder_email_templates(): void
    {
        $admin = User::factory()->create(['role' => 'super_admin']);
        $campaign = Campaign::create([
            'title' => 'Hội nghị Tech',
            'slug' => 'hoi-nghi-tech',
            'status' => 'open',
            'code_prefix' => 'HN',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->patch('/admin/mail-settings', [
            'mail_mailer' => 'smtp',
            'mail_send_mode' => 'sync',
            'mail_host' => 'smtp.gmail.com',
            'mail_port' => 587,
            'mail_encryption' => 'tls',
            'mail_from_name' => 'BTC Tech',
            'mail_submitted_enabled' => '1',
            'mail_submitted_subject' => 'Xác nhận {reg_code}',
            'mail_submitted_header_title' => 'Đã nhận đăng ký',
            'mail_submitted_accent_color' => '#4f46e5',
            'mail_status_tab_present' => '1',
            'mail_status_enabled' => '1',
            'mail_status_approved_subject' => 'Chúc mừng {full_name} đã được duyệt [{reg_code}]',
            'mail_status_approved_header' => 'Xác nhận vé tham dự {campaign_title}',
            'mail_status_body' => 'Hồ sơ {reg_code} của bạn hiện đang ở trạng thái {status}.',
            'mail_status_footer' => 'Ban Tổ Chức Hội nghị Tech',
            'mail_reminder_subject' => 'Hẹn gặp {full_name} ngày mai [{reg_code}]',
            'mail_reminder_header' => 'Vé check-in {campaign_title}',
            'mail_reminder_body' => 'Mang mã {reg_code} tới quầy check-in.',
            'mail_reminder_footer' => 'Hotline hỗ trợ: 0909000111',
        ])->assertRedirect();

        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'full_name' => 'Phạm Gia Bảo',
            'phone' => '0911222333',
            'email' => 'bao@example.com',
            'reg_code' => 'HN-2026-0009',
            'status' => 'approved',
        ]);

        $statusMail = new RegistrationStatusChangedMail($registration);
        $statusMail->assertHasSubject('Chúc mừng Phạm Gia Bảo đã được duyệt [HN-2026-0009]');
        $statusMail->assertSeeInHtml('Xác nhận vé tham dự Hội nghị Tech');
        $statusMail->assertSeeInHtml('Ban Tổ Chức Hội nghị Tech');

        $reminderMail = new RegistrationReminderMail($registration);
        $reminderMail->assertHasSubject('Hẹn gặp Phạm Gia Bảo ngày mai [HN-2026-0009]');
        $reminderMail->assertSeeInHtml('Vé check-in Hội nghị Tech');
        $reminderMail->assertSeeInHtml('Mang mã HN-2026-0009 tới quầy check-in.');
        $reminderMail->assertSeeInHtml('Hotline hỗ trợ: 0909000111');
    }
}
