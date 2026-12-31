<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\CampaignController;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    /**
     * A basic test example.
     */
    public function test_the_application_returns_a_successful_response(): void
    {
        $response = $this->get('/');

        $response->assertStatus(200);
    }

    public function test_public_registration_creates_a_lookup_code(): void
    {
        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin-test@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $user->id,
            'title' => 'Test campaign',
            'slug' => 'test-campaign',
            'status' => 'open',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
        ]);

        $response = $this->post('/dang-ky/test-campaign', [
            'full_name' => 'Nguyen Van A',
            'phone' => '0901234567',
            'email' => 'a@example.com',
            'note' => 'Test',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('registrations', [
            'campaign_id' => $campaign->id,
            'full_name' => 'Nguyen Van A',
            'phone' => '0901234567',
        ]);
    }

    public function test_admin_can_enter_campaign_dates_quickly(): void
    {
        $admin = User::create([
            'name' => 'Admin date',
            'email' => 'admin-date@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Chiến dịch nhập ngày',
            'slug' => 'nhap-ngay-nhanh',
            'start_at' => '20/12/2026 08:00',
            'end_at' => '20/12/2026 23:59',
            'status' => 'open',
        ])->assertRedirect();

        $campaign = Campaign::where('slug', 'nhap-ngay-nhanh')->firstOrFail();
        $this->assertSame('2026-12-20 08:00', $campaign->start_at->format('Y-m-d H:i'));
        $this->assertSame('2026-12-20 23:59', $campaign->end_at->format('Y-m-d H:i'));
    }

    public function test_campaign_rejects_end_time_before_start_time(): void
    {
        $admin = User::create([
            'name' => 'Admin date validation',
            'email' => 'admin-date-validation@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Chiến dịch sai thời gian',
            'slug' => 'sai-thoi-gian',
            'start_at' => '21/12/2026 08:00',
            'end_at' => '20/12/2026 23:59',
            'status' => 'open',
        ])
            ->assertRedirect()
            ->assertSessionHasErrors('end_at');

        $this->assertDatabaseMissing('campaigns', ['slug' => 'sai-thoi-gian']);
    }

    public function test_custom_purpose_does_not_force_fixed_registration_fields(): void
    {
        $admin = User::create([
            'name' => 'Admin custom form',
            'email' => 'admin-custom-form@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Form thiết kế riêng',
            'slug' => 'form-thiet-ke-rieng',
            'form_purpose' => 'custom',
            'registration_mode' => 'custom',
            'form_schema' => '[]',
            'status' => 'open',
        ])
            ->assertRedirect();

        $campaign = Campaign::where('slug', 'form-thiet-ke-rieng')->firstOrFail();
        $this->assertSame('custom', $campaign->registration_mode);
        $this->assertSame('custom', $campaign->form_purpose);
        $this->assertSame([], $campaign->formFields());
    }

    public function test_document_presets_define_event_survey_and_competition_fields(): void
    {
        $controller = app(CampaignController::class);
        $reflection = new \ReflectionMethod($controller, 'purposePresetFields');
        $reflection->setAccessible(true);

        $eventFields = $reflection->invoke($controller, 'event');
        $this->assertContains('session', array_column($eventFields, 'key'));
        $this->assertContains('transport', array_column($eventFields, 'key'));

        $surveyFields = $reflection->invoke($controller, 'survey');
        $this->assertContains('satisfaction', array_column($surveyFields, 'key'));
        $this->assertContains('criteria', array_column($surveyFields, 'key'));

        $competitionFields = $reflection->invoke($controller, 'competition');
        $this->assertContains('registration_type', array_column($competitionFields, 'key'));
        $this->assertContains('health_commitment', array_column($competitionFields, 'key'));
    }

    public function test_campaign_purpose_uses_an_editable_preset_form(): void
    {
        $admin = User::create([
            'name' => 'Admin purpose',
            'email' => 'admin-purpose@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Tuyển thành viên câu lạc bộ',
            'slug' => 'tuyen-thanh-vien',
            'form_purpose' => 'member',
            'registration_mode' => 'individual',
            'status' => 'open',
        ])
            ->assertRedirect();

        $campaign = Campaign::where('slug', 'tuyen-thanh-vien')->firstOrFail();
        $this->assertSame('member', $campaign->form_purpose);
        $this->assertContains('portrait', array_column($campaign->formFields(), 'key'));
        $this->assertContains('department', array_column($campaign->formFields(), 'key'));
        $this->assertContains('rules_commitment', array_column($campaign->formFields(), 'key'));
    }

    public function test_household_campaign_stores_representative_and_members(): void
    {
        $admin = User::create([
            'name' => 'Admin household',
            'email' => 'admin-household@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Đăng ký theo hộ',
            'slug' => 'dang-ky-theo-ho',
            'status' => 'open',
            'registration_mode' => 'household',
            'member_fields' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'relation', 'label' => 'Quan hệ', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
            ],
        ]);

        $this->get('/dang-ky/dang-ky-theo-ho')
            ->assertOk()
            ->assertSee('Tên hộ gia đình / nhóm đại diện')
            ->assertSee('Thành viên trong hộ');

        $this->post('/dang-ky/dang-ky-theo-ho', [
            'full_name' => 'Nguyen Van Chu',
            'phone' => '0987654321',
            'household_name' => 'Gia đình Nguyễn Văn Chu',
            'members' => [
                ['full_name' => 'Nguyen Thi Vo', 'relation' => 'Vợ', 'birth_date' => '1990-01-01'],
                ['full_name' => 'Nguyen Van Con', 'relation' => 'Con', 'birth_date' => '2015-05-10'],
            ],
        ])->assertRedirect();

        $registration = Registration::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame('Gia đình Nguyễn Văn Chu', $registration->extra_data['household_name']);
        $this->assertCount(2, $registration->extra_data['household_members']);
        $this->assertSame('Nguyen Thi Vo', $registration->extra_data['household_members'][0]['full_name']);
    }

    public function test_dynamic_campaign_form_renders_and_stores_custom_fields(): void
    {
        $admin = User::create([
            'name' => 'Admin dynamic',
            'email' => 'admin-dynamic@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Form tuyển tình nguyện viên',
            'slug' => 'form-tinh-nguyen-vien',
            'status' => 'open',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Tên tình nguyện viên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số liên hệ', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'don_vi', 'label' => 'Đơn vị', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'ngay_phan_cong', 'label' => 'Ngày tham gia', 'type' => 'date', 'required' => false, 'options' => []],
            ],
        ]);

        $this->get('/dang-ky/form-tinh-nguyen-vien')
            ->assertOk()
            ->assertSee('Tên tình nguyện viên')
            ->assertSee('Đơn vị')
            ->assertDontSee('Ghi chú');

        $this->post('/dang-ky/form-tinh-nguyen-vien', [
            'full_name' => 'Le Thi B',
            'phone' => '0912345678',
            'don_vi' => 'Chi đoàn A',
            'ngay_phan_cong' => '2026-12-20',
        ])
            ->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'campaign_id' => $campaign->id,
            'full_name' => 'Le Thi B',
            'phone' => '0912345678',
        ]);
        $registration = Registration::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame('Chi đoàn A', $registration->extra_data['don_vi']);
        $this->assertSame('2026-12-20', $registration->extra_data['ngay_phan_cong']);
    }

    public function test_export_template_purpose_can_use_preset_columns(): void
    {
        $admin = User::create([
            'name' => 'Admin export purpose',
            'email' => 'admin-export-purpose@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Khảo sát chất lượng',
            'slug' => 'khao-sat-chat-luong',
            'status' => 'open',
            'form_purpose' => 'survey',
        ]);

        $this->actingAs($admin)->post('/admin/templates', [
            'campaign_id' => $campaign->id,
            'template_purpose' => 'survey',
            'name' => 'Kết quả khảo sát',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'content_html' => '<h1>{{ten_dot_dang_ky}}</h1>{{bang_danh_sach}}',
        ])
            ->assertRedirect();

        $template = DocTemplate::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame('survey', $template->template_purpose);
        $this->assertSame(['stt', 'reg_code', 'full_name', 'phone', 'feedback', 'status'], $template->table_columns);
    }

    public function test_admin_can_create_campaign_specific_individual_print_template(): void
    {
        $admin = User::create([
            'name' => 'Admin templates',
            'email' => 'admin-template@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch in riêng',
            'slug' => 'chien-dich-in-rieng',
            'status' => 'open',
        ]);

        $this->actingAs($admin)->post('/admin/templates', [
            'campaign_id' => $campaign->id,
            'name' => 'Phiếu cá nhân riêng',
            'type' => 'individual',
            'page_size' => 'A5',
            'orientation' => 'portrait',
            'content_html' => '<h1>{{ho_va_ten}}</h1><p>Đơn vị: {{don_vi}}</p><p>Mã: {{ma_dang_ky}}</p>',
            'is_default' => '1',
        ])
            ->assertRedirect();

        $template = DocTemplate::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame('Phiếu cá nhân riêng', $template->name);
        $this->assertTrue($template->is_default);

        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9001',
            'full_name' => 'Nguyen Van M',
            'phone' => '0909009009',
            'extra_data' => ['don_vi' => 'Khối kỹ thuật'],
            'status' => 'approved',
        ]);

        $this->get('/phieu-xac-nhan/'.$registration->reg_code.'/pdf?template_id='.$template->id)
            ->assertOk()
            ->assertHeader('content-disposition');
    }

    public function test_campaign_form_fields_remove_duplicate_keys(): void
    {
        $campaign = new Campaign([
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Tên thành viên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'full_name', 'label' => 'Tên trùng', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'phone', 'label' => 'Số liên hệ', 'type' => 'tel', 'required' => true, 'options' => []],
            ],
        ]);

        $this->assertSame(['full_name', 'phone'], array_column($campaign->formFields(), 'key'));
    }

    public function test_admin_registration_table_shows_each_dynamic_form_field(): void
    {
        $admin = User::create([
            'name' => 'Admin dynamic table',
            'email' => 'admin-dynamic-table@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch bảng động',
            'slug' => 'bang-dong',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Tên thành viên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số liên hệ', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'don_vi', 'label' => 'Đơn vị công tác', 'type' => 'text', 'required' => true, 'options' => []],
            ],
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-7001',
            'full_name' => 'Tran Thi C',
            'phone' => '0977007007',
            'extra_data' => ['don_vi' => 'Phòng Kỹ thuật'],
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations')
            ->assertOk()
            ->assertSee('Tên thành viên')
            ->assertSee('Số liên hệ')
            ->assertSee('Đơn vị công tác')
            ->assertSee('Tran Thi C')
            ->assertSee('Phòng Kỹ thuật');
    }

    public function test_admin_pages_require_login_but_public_registration_does_not(): void
    {
        $this->get('/admin/campaigns')->assertRedirect('/');
        $this->get('/dang-nhap')->assertNotFound();
        $this->get('/login')->assertNotFound();
        $this->get('/')->assertDontSee('Đăng nhập quản trị')->assertDontSee(config('app.admin_login_path'));
        $this->get(route('login'))->assertOk()->assertSee('Đăng nhập quản trị');

        $user = User::create([
            'name' => 'Admin',
            'email' => 'admin-public-test@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        Campaign::create([
            'created_by' => $user->id,
            'title' => 'Public campaign',
            'slug' => 'public-campaign',
            'status' => 'open',
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
        ]);

        $this->get('/dang-ky/public-campaign')->assertOk();
    }

    public function test_admin_can_create_campaign_and_access_management_pages(): void
    {
        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin-flow@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);

        $this->actingAs($admin)->post('/admin/campaigns', [
            'title' => 'Chiến dịch kiểm thử',
            'slug' => 'chien-dich-kiem-thu',
            'description' => 'Dữ liệu thử nghiệm',
            'max_slots' => 50,
            'status' => 'open',
        ])->assertRedirect();

        $this->assertDatabaseHas('campaigns', [
            'title' => 'Chiến dịch kiểm thử',
            'slug' => 'chien-dich-kiem-thu',
        ]);

        $campaign = Campaign::where('slug', 'chien-dich-kiem-thu')->firstOrFail();
        DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu danh sách chiến dịch',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'content_html' => '<h1>{{ten_dot_dang_ky}}</h1>{{bang_danh_sach}}',
            'is_default' => true,
        ]);
        $this->actingAs($admin)
            ->get('/admin/campaigns')
            ->assertOk()
            ->assertSee('PDF')
            ->assertSee('Word')
            ->assertSee('Excel');
        $this->actingAs($admin)->get('/admin/campaigns/'.$campaign->id.'/registrations')->assertOk();
        $this->actingAs($admin)->get('/admin/templates')->assertOk();
        $this->actingAs($admin)->get('/admin/export-logs')->assertOk();
    }

    public function test_exports_and_qr_return_downloadable_responses(): void
    {
        $admin = User::create([
            'name' => 'Admin exports',
            'email' => 'admin-exports@example.com',
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch xuất file',
            'slug' => 'chien-dich-xuat-file',
            'status' => 'open',
        ]);
        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu xuất',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'content_html' => '<h1>{{ten_dot_dang_ky}}</h1><table><tr><td><b>NGƯỜI LẬP DANH SÁCH</b><br>(Ký và ghi rõ họ tên)</td></tr></table>{{bang_danh_sach}}',
            'is_default' => true,
        ]);
        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-0001',
            'full_name' => 'Nguyen Van B',
            'phone' => '0901111111',
            'email' => 'b@example.com',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/export/pdf?template_id='.$template->id)
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/export/docx?template_id='.$template->id)
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/export/xlsx')
            ->assertOk();
        $this->get('/ma-qr/'.$registration->reg_code.'.svg')
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');
        $this->get('/xac-nhan/'.$registration->reg_code)->assertOk();
        $this->get('/phieu-xac-nhan/'.$registration->reg_code.'/pdf')->assertOk();
    }
}
