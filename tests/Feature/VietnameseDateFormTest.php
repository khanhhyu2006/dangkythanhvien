<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VietnameseDateFormTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin-vndate@example.com'): User
    {
        return User::create([
            'name' => 'Admin Date VN',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);
    }

    public function test_public_form_renders_dd_mm_yyyy_and_stores_vietnamese_dates(): void
    {
        $admin = $this->createAdmin('admin-vndate-1@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Đăng ký ngày Việt Nam',
            'slug' => 'dang-ky-ngay-vn',
            'status' => 'open',
            'registration_mode' => 'household',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => true, 'options' => []],
            ],
            'member_fields' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'relation', 'label' => 'Quan hệ', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
            ],
        ]);

        $this->get('/dang-ky/dang-ky-ngay-vn')
            ->assertOk()
            ->assertSee('placeholder="dd/mm/yyyy"', false);

        $this->post('/dang-ky/dang-ky-ngay-vn', [
            'full_name' => 'Nguyen Chu Ho',
            'phone' => '0933000001',
            'birth_date' => '25/12/2000',
            'household_name' => 'Gia đình A',
            'members' => [
                ['full_name' => 'Thanh Vien Mot', 'relation' => 'Vợ', 'birth_date' => '15/08/1995'],
            ],
        ])->assertRedirect();

        $registration = Registration::where('campaign_id', $campaign->id)->firstOrFail();
        $this->assertSame('2000-12-25', $registration->extra_data['birth_date']);
        $this->assertSame('1995-08-15', $registration->extra_data['household_members'][0]['birth_date']);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations')
            ->assertOk()
            ->assertSee('25/12/2000')
            ->assertSee('15/08/1995');

        $this->actingAs($admin)
            ->get('/admin/registrations/'.$registration->id)
            ->assertOk()
            ->assertSee('value="25/12/2000"', false)
            ->assertSee('15/08/1995');

        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Mẫu kiểm tra ngày VN',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'include_all_statuses' => true,
            'table_columns' => ['stt', 'full_name', 'birth_date', 'household_members'],
            'content_html' => '{{bang_danh_sach}}',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id)
            ->assertOk()
            ->assertSee('25/12/2000')
            ->assertSee('15/08/1995');
    }

    public function test_invalid_vietnamese_date_is_rejected_with_clear_message(): void
    {
        $admin = $this->createAdmin('admin-vndate-2@example.com');
        Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Kiểm tra ngày sai',
            'slug' => 'kiem-tra-ngay-sai',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => true, 'options' => []],
            ],
        ]);

        $this->post('/dang-ky/kiem-tra-ngay-sai', [
            'full_name' => 'Test Sai Ngay',
            'phone' => '0933000002',
            'birth_date' => '31/02/2000',
        ])->assertSessionHasErrors([
            'birth_date' => 'Mục Ngày sinh phải đúng định dạng ngày/tháng/năm (dd/mm/yyyy).',
        ]);

        $this->post('/dang-ky/kiem-tra-ngay-sai', [
            'full_name' => 'Test Sai Ngay',
            'phone' => '0933000002',
            'birth_date' => '2000/25/12',
        ])->assertSessionHasErrors('birth_date');
    }

    public function test_admin_manual_create_and_update_accept_dd_mm_yyyy_and_keep_iso_compat(): void
    {
        $admin = $this->createAdmin('admin-vndate-3@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Admin ngày VN',
            'slug' => 'admin-ngay-vn',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
            ],
        ]);

        $this->post('/dang-ky/admin-ngay-vn', [
            'full_name' => 'ISO User',
            'phone' => '0933000010',
            'birth_date' => '1999-07-04',
        ])->assertRedirect();

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/registrations', [
                'full_name' => 'VN Manual',
                'phone' => '0933000011',
                'status' => 'approved',
                'extra' => ['birth_date' => '09/03/1998'],
            ])
            ->assertRedirect();

        $manual = Registration::where('phone', '0933000011')->firstOrFail();
        $this->assertSame('1998-03-09', $manual->extra_data['birth_date']);

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$manual->id, [
                'full_name' => 'VN Manual Updated',
                'phone' => '0933000011',
                'status' => 'approved',
                'extra' => ['birth_date' => '01/05/1997'],
            ])
            ->assertRedirect();

        $this->assertSame('1997-05-01', $manual->fresh()->extra_data['birth_date']);
        $this->actingAs($admin)
            ->get('/admin/registrations/'.$manual->id)
            ->assertOk()
            ->assertSee('value="01/05/1997"', false);
    }
}
