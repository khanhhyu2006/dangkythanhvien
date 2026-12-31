<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Models\User;
use App\Support\DocTemplatePresets;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class TemplatePresetsTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(): User
    {
        return User::create([
            'name' => 'Admin Templates',
            'email' => 'admin-presets@example.com',
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);
    }

    public function test_each_purpose_has_distinct_list_and_individual_layouts(): void
    {
        $purposes = ['custom', 'event', 'member', 'household', 'survey', 'competition'];
        $listContents = [];
        $individualContents = [];
        $listNames = [];
        $individualNames = [];

        foreach ($purposes as $purpose) {
            $list = DocTemplatePresets::get($purpose, 'list');
            $individual = DocTemplatePresets::get($purpose, 'individual');

            $this->assertNotSame($list['content_html'], $individual['content_html'], "List and individual should differ for {$purpose}");
            $this->assertStringContainsString('{{bang_danh_sach}}', $list['content_html']);
            $this->assertStringContainsString('{{ma_qr}}', $individual['content_html']);

            $listContents[] = $list['content_html'];
            $individualContents[] = $individual['content_html'];
            $listNames[] = $list['name'];
            $individualNames[] = $individual['name'];
        }

        $this->assertCount(6, array_unique($listContents));
        $this->assertCount(6, array_unique($individualContents));
        $this->assertCount(6, array_unique($listNames));
        $this->assertCount(6, array_unique($individualNames));
    }

    public function test_templates_page_shows_all_quick_presets_with_descriptions(): void
    {
        $admin = $this->createAdmin();

        $response = $this->actingAs($admin)->get('/admin/templates')->assertOk();

        foreach (['custom', 'event', 'member', 'household', 'survey', 'competition'] as $purpose) {
            $meta = DocTemplatePresets::all()[$purpose];
            $response->assertSee($meta['label']);
            $response->assertSee($meta['description']);
        }
    }

    public function test_all_six_preset_layouts_preview_and_export_docx_successfully(): void
    {
        $admin = $this->createAdmin();
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch kiểm thử mẫu',
            'slug' => 'chien-dich-mau',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'organization', 'label' => 'Đơn vị', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'session', 'label' => 'Ca tham gia', 'type' => 'select', 'required' => false, 'options' => ['Sáng', 'Chiều']],
                ['key' => 'category', 'label' => 'Hạng mục', 'type' => 'text', 'required' => false, 'options' => []],
            ],
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9901',
            'full_name' => 'Tran Van Test',
            'phone' => '0999000001',
            'status' => 'approved',
            'extra_data' => [
                'organization' => 'Phòng Demo',
                'session' => 'Sáng',
                'category' => 'Bảng A',
            ],
        ]);

        $expectedHeadings = [
            'event' => ['DANH SÁCH ĐẠI BIỂU', 'THẺ XÁC NHẬN THAM DỰ'],
            'member' => ['DANH SÁCH ỨNG VIÊN', 'ĐƠN ĐĂNG KÝ GIA NHẬP THÀNH VIÊN'],
            'household' => ['BẢNG KÊ DANH SÁCH ĐĂNG KÝ THEO HỘ GIA ĐÌNH', 'PHIẾU KHAI BÁO THÔNG TIN HỘ GIA ĐÌNH'],
            'survey' => ['BÁO CÁO TỔNG HỢP KẾT QUẢ KHẢO SÁT', 'PHIẾU GHI NHẬN PHẢN HỒI KHẢO SÁT'],
            'competition' => ['DANH SÁCH VẬN ĐỘNG VIÊN', 'THẺ VẬN ĐỘNG VIÊN'],
            'custom' => ['Chiến dịch kiểm thử mẫu', 'PHIẾU XÁC NHẬN'],
        ];

        foreach ($expectedHeadings as $purpose => [$listHeading, $individualHeading]) {
            foreach (['list', 'individual'] as $type) {
                $preset = DocTemplatePresets::get($purpose, $type);
                $template = DocTemplate::create([
                    'campaign_id' => $campaign->id,
                    'template_purpose' => $purpose,
                    'name' => $preset['name'],
                    'type' => $type,
                    'page_size' => $preset['page_size'],
                    'orientation' => $preset['orientation'],
                    'header_html' => $preset['header_html'],
                    'content_html' => $preset['content_html'],
                    'footer_html' => $preset['footer_html'],
                    'table_columns' => $preset['columns'],
                    'include_all_statuses' => true,
                ]);

                $this->actingAs($admin)
                    ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id)
                    ->assertOk()
                    ->assertSee($type === 'list' ? $listHeading : $individualHeading);

                $this->actingAs($admin)
                    ->get('/admin/campaigns/'.$campaign->id.'/export/docx?template_id='.$template->id)
                    ->assertOk();
            }
        }
    }
}
