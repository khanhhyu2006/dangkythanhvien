<?php

namespace Tests\Feature;

use App\Exports\RegistrationExport;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseOneFixesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin-p1@example.com'): User
    {
        return User::create([
            'name' => 'Admin Phase 1',
            'email' => $email,
            'password' => Hash::make('password'),
            'role' => 'super_admin',
        ]);
    }

    public function test_multi_option_checkbox_accepts_valid_array_and_rejects_invalid_values(): void
    {
        $admin = $this->createAdmin('admin-cb-multi@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Khảo sát checkbox',
            'slug' => 'khao-sat-checkbox',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'liked', 'label' => 'Điểm thích nhất', 'type' => 'checkbox', 'required' => true, 'options' => ['Nhanh', 'Tiện lợi', 'Thân thiện']],
            ],
        ]);

        $this->post('/dang-ky/khao-sat-checkbox', [
            'full_name' => 'Nguyen A',
            'phone' => '0901000001',
            'liked' => ['Giá trị lạ'],
        ])->assertSessionHasErrors('liked.0');

        $this->post('/dang-ky/khao-sat-checkbox', [
            'full_name' => 'Nguyen A',
            'phone' => '0901000001',
            'liked' => ['Nhanh', 'Thân thiện'],
        ])->assertRedirect();

        $registration = Registration::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame(['Nhanh', 'Thân thiện'], $registration->extra_data['liked']);
    }

    public function test_required_single_checkbox_rejects_zero_and_accepts_one(): void
    {
        $admin = $this->createAdmin('admin-cb-single@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Cam kết nội quy',
            'slug' => 'cam-ket-noi-quy',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'rules_commitment', 'label' => 'Cam kết nội quy', 'type' => 'checkbox', 'required' => true, 'options' => []],
            ],
        ]);

        $this->post('/dang-ky/cam-ket-noi-quy', [
            'full_name' => 'Nguyen B',
            'phone' => '0901000002',
            'rules_commitment' => '0',
        ])->assertSessionHasErrors('rules_commitment');

        $this->post('/dang-ky/cam-ket-noi-quy', [
            'full_name' => 'Nguyen B',
            'phone' => '0901000002',
            'rules_commitment' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('registrations', [
            'campaign_id' => $campaign->id,
            'phone' => '0901000002',
        ]);
    }

    public function test_likert_validates_and_displays_criteria_labels_in_admin_and_preview(): void
    {
        $admin = $this->createAdmin('admin-likert@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Khảo sát Likert',
            'slug' => 'khao-sat-likert',
            'status' => 'open',
            'form_purpose' => 'survey',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'criteria', 'label' => 'Đánh giá tiêu chí', 'type' => 'likert', 'required' => true, 'options' => ['Chất lượng', 'Thái độ']],
            ],
        ]);

        $this->post('/dang-ky/khao-sat-likert', [
            'full_name' => 'Tran C',
            'phone' => '0901000003',
            'criteria' => [0 => 4],
        ])->assertSessionHasErrors('criteria');

        $this->post('/dang-ky/khao-sat-likert', [
            'full_name' => 'Tran C',
            'phone' => '0901000003',
            'criteria' => [0 => 4, 1 => 5],
        ])->assertRedirect();

        $registration = Registration::where('campaign_id', $campaign->id)->firstOrFail();
        $registration->update(['status' => 'approved']);

        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu Likert',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'table_columns' => ['stt', 'full_name', 'criteria', 'status'],
            'include_all_statuses' => true,
            'content_html' => '{{bang_danh_sach}}',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations')
            ->assertOk()
            ->assertSee('Chất lượng: 4/5; Thái độ: 5/5');

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id)
            ->assertOk()
            ->assertSee('Chất lượng: 4/5; Thái độ: 5/5');
    }

    public function test_rejected_registrations_do_not_consume_max_slots(): void
    {
        $admin = $this->createAdmin('admin-slots@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Giới hạn slot',
            'slug' => 'gioi-han-slot',
            'status' => 'open',
            'max_slots' => 1,
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-8101',
            'full_name' => 'Nguoi Bi Tu Choi',
            'phone' => '0901000004',
            'status' => 'rejected',
        ]);

        $this->get('/dang-ky/gioi-han-slot')
            ->assertOk()
            ->assertSee('Gửi đăng ký');

        $this->post('/dang-ky/gioi-han-slot', [
            'full_name' => 'Nguoi Bi Tu Choi',
            'phone' => '0901000004',
        ])->assertRedirect();

        $this->get('/dang-ky/gioi-han-slot')
            ->assertOk()
            ->assertSee('Đợt đăng ký đã đủ số lượng');
    }

    public function test_lookup_by_phone_returns_all_matching_registrations_with_vietnamese_status(): void
    {
        $admin = $this->createAdmin('admin-lookup@example.com');
        $campaignA = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Sự kiện A',
            'slug' => 'su-kien-a',
            'status' => 'open',
        ]);
        $campaignB = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Sự kiện B',
            'slug' => 'su-kien-b',
            'status' => 'open',
        ]);

        Registration::create([
            'campaign_id' => $campaignA->id,
            'reg_code' => 'REG-2026-8201',
            'full_name' => 'Le D',
            'phone' => '0901000005',
            'status' => 'approved',
        ]);
        Registration::create([
            'campaign_id' => $campaignB->id,
            'reg_code' => 'REG-2026-8202',
            'full_name' => 'Le D',
            'phone' => '0901000005',
            'status' => 'pending',
        ]);

        $this->get('/tra-cuu?ma=0901000005')
            ->assertOk()
            ->assertSee('Sự kiện A')
            ->assertSee('Sự kiện B')
            ->assertSee('Đã xác nhận')
            ->assertSee('Chờ duyệt');
    }

    public function test_household_export_preserves_custom_member_fields_and_cleans_temp_docx(): void
    {
        $admin = $this->createAdmin('admin-hh-export@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Hộ gia đình tùy chỉnh',
            'slug' => 'ho-gia-dinh-tuy-chinh',
            'status' => 'open',
            'registration_mode' => 'household',
            'member_fields' => [
                ['key' => 'full_name', 'label' => 'Họ tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'birth_year', 'label' => 'Năm sinh', 'type' => 'number', 'required' => false, 'options' => []],
                ['key' => 'identity_code', 'label' => 'Mã CCCD', 'type' => 'text', 'required' => false, 'options' => []],
            ],
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-8301',
            'full_name' => 'Chu Ho',
            'phone' => '0901000006',
            'status' => 'approved',
            'extra_data' => [
                'household_name' => 'Gia đình ông Chu',
                'household_members' => [
                    ['full_name' => 'Thành viên Một', 'birth_year' => '1992', 'identity_code' => '079092000123'],
                ],
            ],
        ]);

        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu hộ',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'include_all_statuses' => true,
            'content_html' => '{{bang_danh_sach}}',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id)
            ->assertOk()
            ->assertSee('Thành viên Một')
            ->assertSee('1992')
            ->assertSee('079092000123');

        $response = $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/export/docx?template_id='.$template->id)
            ->assertOk();

        $this->assertFileDoesNotExist(storage_path('app/danh-sach-ho-gia-dinh-tuy-chinh.docx'));
        $this->assertStringContainsString('danh-sach-ho-gia-dinh-tuy-chinh.docx', (string) $response->headers->get('content-disposition'));
    }

    public function test_preview_sanitizes_dangerous_html_while_keeping_table_markup(): void
    {
        $admin = $this->createAdmin('admin-xss@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Kiểm thử XSS',
            'slug' => 'kiem-thu-xss',
            'status' => 'open',
        ]);
        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu XSS',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'include_all_statuses' => true,
            'content_html' => '<h1>Tiêu đề an toàn</h1><script>alert(1)</script><img src="x" onerror="alert(2)">{{bang_danh_sach}}',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id)
            ->assertOk()
            ->assertSee('Tiêu đề an toàn')
            ->assertSee('<table', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('onerror="alert(2)"', false);
    }

    public function test_team_competition_stores_members_only_for_team_entries(): void
    {
        $admin = $this->createAdmin('admin-comp@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Giải đấu cầu lông',
            'slug' => 'giai-dau-cau-long',
            'status' => 'open',
            'form_purpose' => 'competition',
            'registration_mode' => 'individual',
            'form_schema' => [
                ['key' => 'registration_type', 'label' => 'Hình thức đăng ký', 'type' => 'radio', 'required' => true, 'options' => ['Cá nhân', 'Đồng đội']],
                ['key' => 'team_name', 'label' => 'Tên đội', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
            ],
            'member_fields' => [
                ['key' => 'full_name', 'label' => 'Họ tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'role', 'label' => 'Vai trò', 'type' => 'text', 'required' => false, 'options' => []],
            ],
        ]);

        $this->post('/dang-ky/giai-dau-cau-long', [
            'registration_type' => 'Cá nhân',
            'full_name' => 'Vận động viên 1',
            'phone' => '0901000010',
        ])->assertRedirect();

        $this->post('/dang-ky/giai-dau-cau-long', [
            'registration_type' => 'Đồng đội',
            'full_name' => 'Đội trưởng',
            'phone' => '0901000011',
        ])->assertSessionHasErrors(['team_name', 'members']);

        $this->post('/dang-ky/giai-dau-cau-long', [
            'registration_type' => 'Đồng đội',
            'team_name' => 'Đội Sấm Sét',
            'full_name' => 'Đội trưởng',
            'phone' => '0901000011',
            'members' => [
                ['full_name' => 'Thành viên A', 'role' => 'Đánh đôi'],
            ],
        ])->assertRedirect();

        $teamReg = Registration::where('phone', '0901000011')->firstOrFail();
        $this->assertSame('Đội Sấm Sét', $teamReg->extra_data['team_name']);
        $this->assertSame('Thành viên A', $teamReg->extra_data['household_members'][0]['full_name']);
    }

    public function test_excel_export_respects_status_filter_and_defaults_to_all_non_deleted(): void
    {
        $admin = $this->createAdmin('admin-xlsx@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Xuất Excel lọc',
            'slug' => 'xuat-excel-loc',
            'status' => 'open',
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-8401',
            'full_name' => 'Da Duyet',
            'phone' => '0901000020',
            'status' => 'approved',
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-8402',
            'full_name' => 'Cho Duyet',
            'phone' => '0901000021',
            'status' => 'pending',
        ]);

        $allExport = new RegistrationExport($campaign);
        $this->assertCount(2, $allExport->collection());
        $this->assertContains('Trạng thái', $allExport->headings());

        $approvedExport = new RegistrationExport($campaign, 'approved');
        $this->assertCount(1, $approvedExport->collection());

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/export/xlsx?status=pending')
            ->assertOk();
    }
}
