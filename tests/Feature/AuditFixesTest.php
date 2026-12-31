<?php

namespace Tests\Feature;

use App\Exports\RegistrationExport;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\ExportLog;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin-audit@example.com'): User
    {
        return User::create([
            'name' => 'Admin Audit',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);
    }

    public function test_duplicate_campaign_title_without_slug_generates_unique_slug(): void
    {
        $admin = $this->createAdmin('admin-dup-slug@example.com');

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Sự kiện thường niên',
            'status' => 'open',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Sự kiện thường niên',
            'status' => 'open',
        ])->assertRedirect();

        $this->assertDatabaseHas('campaigns', ['slug' => 'su-kien-thuong-nien']);
        $this->assertDatabaseHas('campaigns', ['slug' => 'su-kien-thuong-nien-2']);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Sự kiện khác',
            'slug' => 'su-kien-thuong-nien',
            'status' => 'open',
        ])->assertSessionHasErrors('slug');
    }

    public function test_campaign_description_update_and_search_filter_work(): void
    {
        $admin = $this->createAdmin('admin-desc-filter@example.com');
        $campaignA = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Hội thảo Alpha',
            'slug' => 'hoi-thao-alpha',
            'description' => 'Mô tả cũ',
            'status' => 'open',
        ]);
        Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Hội thảo Beta',
            'slug' => 'hoi-thao-beta',
            'status' => 'draft',
        ]);

        $this->actingAs($admin)->patch('/admin/campaigns/'.$campaignA->id, [
            'title' => 'Hội thảo Alpha',
            'slug' => 'hoi-thao-alpha',
            'description' => 'Mô tả mới đã cập nhật',
            'status' => 'open',
        ])->assertRedirect();

        $this->assertSame('Mô tả mới đã cập nhật', $campaignA->fresh()->description);

        $this->actingAs($admin)
            ->get('/admin/campaigns?q=Alpha&status=open')
            ->assertOk()
            ->assertSee('Mô tả mới đã cập nhật')
            ->assertDontSee('Hội thảo Beta');
    }

    public function test_soft_deleted_campaign_returns_404_on_confirmation_and_pdf(): void
    {
        $admin = $this->createAdmin('admin-softdel@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch xóa mềm',
            'slug' => 'chien-dich-xoa-mem',
            'status' => 'open',
        ]);
        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-7701',
            'full_name' => 'Test Soft Delete',
            'phone' => '0944000001',
            'status' => 'approved',
        ]);

        $campaign->delete();

        $this->get('/xac-nhan/'.$registration->reg_code)->assertNotFound();
        $this->get('/phieu-xac-nhan/'.$registration->reg_code.'/pdf')->assertNotFound();
        $this->get('/tra-cuu?ma='.$registration->reg_code)
            ->assertOk()
            ->assertDontSee('Test Soft Delete');
    }

    public function test_default_template_flag_is_scoped_by_type(): void
    {
        $admin = $this->createAdmin('admin-tpl-scope@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Tách mặc định mẫu',
            'slug' => 'tach-mac-dinh-mau',
            'status' => 'open',
        ]);

        $this->actingAs($admin)->post('/admin/templates', [
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu danh sách mặc định',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'landscape',
            'content_html' => '{{bang_danh_sach}}',
            'is_default' => '1',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/admin/templates', [
            'campaign_id' => $campaign->id,
            'name' => 'Thẻ cá nhân mặc định',
            'type' => 'individual',
            'page_size' => 'A5',
            'orientation' => 'portrait',
            'content_html' => '{{ho_va_ten}}',
            'is_default' => '1',
        ])->assertRedirect();

        $listTemplate = DocTemplate::where('name', 'Mẫu danh sách mặc định')->firstOrFail();
        $individualTemplate = DocTemplate::where('name', 'Thẻ cá nhân mặc định')->firstOrFail();

        $this->assertTrue($listTemplate->is_default);
        $this->assertTrue($individualTemplate->is_default);
    }

    public function test_global_templates_appear_on_campaign_card_and_individual_pdf(): void
    {
        $admin = $this->createAdmin('admin-global-tpl@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch dùng mẫu chung',
            'slug' => 'dung-mau-chung',
            'status' => 'open',
        ]);
        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-7710',
            'full_name' => 'Global User',
            'phone' => '0944000010',
            'status' => 'approved',
        ]);

        DocTemplate::create([
            'campaign_id' => null,
            'name' => 'Mẫu list chung',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'content_html' => '{{bang_danh_sach}}',
            'is_default' => true,
        ]);
        DocTemplate::create([
            'campaign_id' => null,
            'name' => 'Mẫu cá nhân chung',
            'type' => 'individual',
            'page_size' => 'A5',
            'orientation' => 'portrait',
            'content_html' => '<h1>{{ho_va_ten}}</h1>',
            'is_default' => true,
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns')
            ->assertOk()
            ->assertSee('PDF')
            ->assertSee('Word');

        $this->get('/phieu-xac-nhan/'.$registration->reg_code.'/pdf')
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_anonymous_survey_respects_optional_phone_and_uses_respondent_name(): void
    {
        $admin = $this->createAdmin('admin-anon-survey@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Khảo sát ẩn danh',
            'slug' => 'khao-sat-an-danh',
            'status' => 'open',
            'form_purpose' => 'survey',
            'form_schema' => [
                ['key' => 'respondent', 'label' => 'Người trả lời', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => false, 'options' => []],
                ['key' => 'feedback', 'label' => 'Góp ý', 'type' => 'textarea', 'required' => true, 'options' => []],
            ],
        ]);

        $this->post('/dang-ky/khao-sat-an-danh', [
            'respondent' => 'Khách ẩn danh 01',
            'feedback' => 'Rất tốt!',
        ])->assertRedirect();

        $registration = Registration::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame('Khách ẩn danh 01', $registration->full_name);
        $this->assertSame('Không cung cấp', $registration->phone);
    }

    public function test_excel_export_filters_by_checkin_and_export_logs_filter_works(): void
    {
        $admin = $this->createAdmin('admin-audit-export@example.com');
        $campaignA = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Xuất kiểm tra A',
            'slug' => 'xuat-kiem-tra-a',
            'status' => 'open',
        ]);
        $campaignB = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Xuất kiểm tra B',
            'slug' => 'xuat-kiem-tra-b',
            'status' => 'open',
        ]);

        Registration::create([
            'campaign_id' => $campaignA->id,
            'reg_code' => 'REG-2026-7721',
            'full_name' => 'Da Checkin',
            'phone' => '0944000021',
            'status' => 'approved',
            'checked_in_at' => now(),
        ]);
        Registration::create([
            'campaign_id' => $campaignA->id,
            'reg_code' => 'REG-2026-7722',
            'full_name' => 'Chua Checkin',
            'phone' => '0944000022',
            'status' => 'approved',
        ]);

        $checkedIn = new RegistrationExport($campaignA, '', '', 'checked_in');
        $notCheckedIn = new RegistrationExport($campaignA, '', '', 'not_checked_in');

        $this->assertCount(1, $checkedIn->collection());
        $this->assertCount(1, $notCheckedIn->collection());

        ExportLog::create([
            'user_id' => $admin->id,
            'campaign_id' => $campaignA->id,
            'format' => 'xlsx',
            'total_records' => 1,
            'exported_at' => now(),
        ]);
        ExportLog::create([
            'user_id' => $admin->id,
            'campaign_id' => $campaignB->id,
            'format' => 'pdf',
            'total_records' => 2,
            'exported_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/admin/export-logs?campaign_id='.$campaignA->id.'&format=xlsx')
            ->assertOk()
            ->assertSee('<td class="p-4">Xuất kiểm tra A</td>', false)
            ->assertDontSee('<td class="p-4">Xuất kiểm tra B</td>', false);
    }

    public function test_force_destroy_campaign_deletes_uploaded_registration_files(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('registration-files/avatar-test.png', 'fake-image');

        $admin = $this->createAdmin('admin-force-file@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Dọn file đính kèm',
            'slug' => 'don-file-dinh-kem',
            'status' => 'draft',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'portrait', 'label' => 'Ảnh chân dung', 'type' => 'file', 'required' => false, 'options' => []],
            ],
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-7731',
            'full_name' => 'Co File',
            'phone' => '0944000031',
            'status' => 'approved',
            'extra_data' => ['portrait' => 'registration-files/avatar-test.png'],
        ]);

        $campaign->delete();

        $this->actingAs($admin)
            ->delete('/admin/campaigns/'.$campaign->id.'/force')
            ->assertRedirect();

        Storage::disk('public')->assertMissing('registration-files/avatar-test.png');
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
    }
}
