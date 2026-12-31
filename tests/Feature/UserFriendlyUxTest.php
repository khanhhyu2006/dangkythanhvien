<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserFriendlyUxTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin-ux@example.com'): User
    {
        return User::create([
            'name' => 'Admin UX',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);
    }

    public function test_validation_errors_are_displayed_in_vietnamese_with_custom_field_labels(): void
    {
        $admin = $this->createAdmin('admin-vi-val@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Kiểm thử tiếng Việt',
            'slug' => 'kiem-thu-tieng-viet',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'don_vi', 'label' => 'Đơn vị công tác', 'type' => 'text', 'required' => true, 'options' => []],
            ],
        ]);

        $response = $this->from('/dang-ky/kiem-thu-tieng-viet')
            ->post('/dang-ky/kiem-thu-tieng-viet', [
                'full_name' => 'Nguyen Van Test',
                'phone' => '0988000111',
            ]);

        $response->assertSessionHasErrors([
            'don_vi' => 'Vui lòng nhập hoặc chọn Đơn vị công tác.',
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9951',
            'full_name' => 'Da Co',
            'phone' => '0988000111',
            'status' => 'approved',
        ]);

        $dupResponse = $this->from('/dang-ky/kiem-thu-tieng-viet')
            ->post('/dang-ky/kiem-thu-tieng-viet', [
                'full_name' => 'Nguoi Moi',
                'phone' => '0988000111',
                'don_vi' => 'Phòng Kinh doanh',
            ]);

        $dupResponse->assertSessionHasErrors([
            'phone' => 'Số điện thoại này đã được đăng ký trước đó.',
        ]);
    }

    public function test_registration_page_shows_quick_filter_pills_with_accurate_counts(): void
    {
        $admin = $this->createAdmin('admin-pills@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Lọc nhanh',
            'slug' => 'loc-nhanh',
            'status' => 'open',
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9961',
            'full_name' => 'A',
            'phone' => '0988100001',
            'status' => 'pending',
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9962',
            'full_name' => 'B',
            'phone' => '0988100002',
            'status' => 'approved',
            'checked_in_at' => now(),
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9963',
            'full_name' => 'C',
            'phone' => '0988100003',
            'status' => 'rejected',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations')
            ->assertOk()
            ->assertSee('Tất cả (3)')
            ->assertSee('Chờ duyệt (1)')
            ->assertSee('Đã duyệt (1)')
            ->assertSee('Từ chối (1)')
            ->assertSee('Đã check-in (1)');
    }

    public function test_public_lookup_shows_qr_code_and_home_shows_remaining_slots_and_login_link(): void
    {
        $admin = $this->createAdmin('admin-home-ux@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Sự kiện mở',
            'slug' => 'su-kien-mo',
            'status' => 'open',
            'max_slots' => 10,
            'start_at' => now()->subDay(),
            'end_at' => now()->addDay(),
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9971',
            'full_name' => 'Khach Co QR',
            'phone' => '0988200001',
            'status' => 'approved',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Đăng nhập quản trị')
            ->assertSee('Còn 9 chỗ');

        $this->get('/tra-cuu?ma=REG-2026-9971')
            ->assertOk()
            ->assertSee('/ma-qr/REG-2026-9971.svg');
    }
}
