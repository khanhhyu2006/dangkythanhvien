<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use App\Models\Campaign;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use App\Models\DocTemplate;
use App\Models\Registration;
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

    public function test_admin_pages_require_login_but_public_registration_does_not(): void
    {
        $this->get('/admin/campaigns')->assertRedirect('/dang-nhap');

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
        $this->actingAs($admin)->get('/admin/campaigns/' . $campaign->id . '/registrations')->assertOk();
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
            'content_html' => '<h1>{{ten_dot_dang_ky}}</h1>{{bang_danh_sach}}',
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
            ->get('/admin/campaigns/' . $campaign->id . '/export/pdf?template_id=' . $template->id)
            ->assertOk()
            ->assertHeader('content-disposition');
        $this->actingAs($admin)
            ->get('/admin/campaigns/' . $campaign->id . '/export/docx?template_id=' . $template->id)
            ->assertOk();
        $this->actingAs($admin)
            ->get('/admin/campaigns/' . $campaign->id . '/export/xlsx')
            ->assertOk();
        $this->get('/ma-qr/' . $registration->reg_code . '.svg')
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');
        $this->get('/xac-nhan/' . $registration->reg_code)->assertOk();
        $this->get('/phieu-xac-nhan/' . $registration->reg_code . '/pdf')->assertOk();
    }
}
