<?php

namespace Tests\Feature;

use App\Mail\RegistrationReminderMail;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AdvancedEnhancementsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin-enh@example.com'): User
    {
        return User::create([
            'name' => 'Admin Enhancement',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);
    }

    public function test_admin_can_update_household_members_including_vietnamese_dates(): void
    {
        $admin = $this->createAdmin('admin-hh-edit@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Hộ gia đình sửa thành viên',
            'slug' => 'ho-gia-dinh-sua-tv',
            'status' => 'open',
            'registration_mode' => 'household',
            'member_fields' => [
                ['key' => 'full_name', 'label' => 'Họ tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'relation', 'label' => 'Quan hệ', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
            ],
        ]);
        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-6101',
            'full_name' => 'Chu Ho',
            'phone' => '0955000001',
            'status' => 'approved',
            'extra_data' => [
                'household_name' => 'Gia đình A',
                'household_members' => [
                    ['full_name' => 'Cu', 'relation' => 'Con', 'birth_date' => '2010-01-01'],
                ],
            ],
        ]);

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$registration->id, [
                'full_name' => 'Chu Ho Moi',
                'phone' => '0955000001',
                'status' => 'approved',
                'household_name' => 'Gia đình A',
                'members' => [
                    ['full_name' => 'Thanh Vien Sua', 'relation' => 'Vợ', 'birth_date' => '20/10/1992'],
                    ['full_name' => 'Thanh Vien Them', 'relation' => 'Con', 'birth_date' => '05/06/2018'],
                ],
            ])
            ->assertRedirect();

        $members = $registration->fresh()->extra_data['household_members'];
        $this->assertCount(2, $members);
        $this->assertSame('Thanh Vien Sua', $members[0]['full_name']);
        $this->assertSame('1992-10-20', $members[0]['birth_date']);
        $this->assertSame('2018-06-05', $members[1]['birth_date']);
    }

    public function test_preview_and_pdf_respect_status_search_and_checkin_filters(): void
    {
        $admin = $this->createAdmin('admin-filter-preview@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Lọc khi xem trước',
            'slug' => 'loc-khi-xem-truoc',
            'status' => 'open',
        ]);
        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu lọc',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'include_all_statuses' => true,
            'content_html' => '{{bang_danh_sach}}',
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-6201',
            'full_name' => 'Khach CheckedIn',
            'phone' => '0955100001',
            'status' => 'approved',
            'checked_in_at' => now(),
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-6202',
            'full_name' => 'Khach ChuaCheckin',
            'phone' => '0955100002',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id.'?checkin=checked_in')
            ->assertOk()
            ->assertSee('Khach CheckedIn')
            ->assertDontSee('Khach ChuaCheckin');

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/export/pdf?template_id='.$template->id.'&checkin=checked_in')
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_csv_import_and_template_download_work_and_skip_duplicates(): void
    {
        $admin = $this->createAdmin('admin-import@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Nhập từ Excel',
            'slug' => 'nhap-tu-excel',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'don_vi', 'label' => 'Đơn vị', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
            ],
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations/import-template')
            ->assertOk()
            ->assertHeader('content-disposition');

        $csv = "Họ và tên,Số điện thoại,Email,Ghi chú,Đơn vị,Ngày sinh\n"
            ."Nguyen Import 1,0955200001,imp1@example.com,Ghi chú 1,Phòng A,25/12/2000\n"
            ."Nguyen Import Trung,0955200001,dup@example.com,,Phòng B,01/01/2001\n"
            .",0955200002,,,,\n";

        $file = UploadedFile::fake()->createWithContent('danh-sach.csv', $csv);

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/registrations/import', [
                'file' => $file,
                'default_status' => 'approved',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, Registration::where('campaign_id', $campaign->id)->count());
        $reg = Registration::where('phone', '0955200001')->firstOrFail();
        $this->assertSame('Nguyen Import 1', $reg->full_name);
        $this->assertSame('Phòng A', $reg->extra_data['don_vi']);
        $this->assertSame('2000-12-25', $reg->extra_data['birth_date']);
        $this->assertSame('approved', $reg->status);
    }

    public function test_honeypot_blocks_bot_submissions_on_public_form(): void
    {
        $admin = $this->createAdmin('admin-honeypot@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chống bot',
            'slug' => 'chong-bot',
            'status' => 'open',
        ]);

        $this->post('/dang-ky/chong-bot', [
            'full_name' => 'Bot Spam',
            'phone' => '0955300001',
            'website_url' => 'https://spam.example.com',
        ])->assertSessionHasErrors('form');

        $this->assertDatabaseMissing('registrations', ['campaign_id' => $campaign->id]);
    }

    public function test_reminder_emails_are_queued_only_for_approved_registrations_with_email(): void
    {
        Mail::fake();
        $admin = $this->createAdmin('admin-remind@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Nhắc lịch sự kiện',
            'slug' => 'nhac-lich-su-kien',
            'status' => 'open',
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-6401',
            'full_name' => 'Approved Email',
            'phone' => '0955400001',
            'email' => 'approved@example.com',
            'status' => 'approved',
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-6402',
            'full_name' => 'Pending Email',
            'phone' => '0955400002',
            'email' => 'pending@example.com',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/registrations/remind')
            ->assertRedirect()
            ->assertSessionHas('success');

        Mail::assertQueued(RegistrationReminderMail::class, 1);
        Mail::assertQueued(RegistrationReminderMail::class, fn (RegistrationReminderMail $mail): bool => $mail->hasTo('approved@example.com'));
    }

    public function test_close_expired_campaigns_command_closes_only_past_due_open_campaigns(): void
    {
        $admin = $this->createAdmin('admin-cron@example.com');
        $expired = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Đã hết hạn',
            'slug' => 'da-het-han',
            'status' => 'open',
            'end_at' => now()->subMinute(),
        ]);
        $active = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Còn hạn',
            'slug' => 'con-han',
            'status' => 'open',
            'end_at' => now()->addDay(),
        ]);

        $this->artisan('campaigns:close-expired')->assertSuccessful();

        $this->assertSame('closed', $expired->fresh()->status);
        $this->assertSame('open', $active->fresh()->status);
    }
}
