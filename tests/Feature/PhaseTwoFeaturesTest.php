<?php

namespace Tests\Feature;

use App\Models\Campaign;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PhaseTwoFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function createUser(string $email, string $role = 'super_admin'): User
    {
        return User::create([
            'name' => $role === 'super_admin' ? 'Super Admin' : 'Editor User',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => $role,
        ]);
    }

    public function test_rejection_reason_shows_in_lookup_and_clears_when_approved(): void
    {
        $admin = $this->createUser('admin-reject@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Sự kiện duyệt hồ sơ',
            'slug' => 'su-kien-duyet-ho-so',
            'status' => 'open',
        ]);
        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9101',
            'full_name' => 'Tran Thi Reject',
            'phone' => '0911000001',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$registration->id.'/status', [
                'status' => 'rejected',
                'rejection_reason' => 'Thiếu ảnh CCCD rõ nét',
            ])
            ->assertRedirect();

        $this->assertSame('Thiếu ảnh CCCD rõ nét', $registration->fresh()->rejection_reason);

        $this->get('/tra-cuu?ma=REG-2026-9101')
            ->assertOk()
            ->assertSee('Từ chối')
            ->assertSee('Thiếu ảnh CCCD rõ nét');

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$registration->id.'/status', [
                'status' => 'approved',
            ])
            ->assertRedirect();

        $this->assertNull($registration->fresh()->rejection_reason);
    }

    public function test_bulk_actions_are_scoped_to_campaign_and_enforce_permissions(): void
    {
        $admin = $this->createUser('admin-bulk@example.com', 'super_admin');
        $editor = $this->createUser('editor-bulk@example.com', 'editor');

        $campaignA = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch A',
            'slug' => 'chien-dich-a',
            'status' => 'open',
        ]);
        $campaignB = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Chiến dịch B',
            'slug' => 'chien-dich-b',
            'status' => 'open',
        ]);

        $regA1 = Registration::create([
            'campaign_id' => $campaignA->id,
            'reg_code' => 'REG-2026-9201',
            'full_name' => 'User A1',
            'phone' => '0912000001',
            'status' => 'pending',
        ]);
        $regA2 = Registration::create([
            'campaign_id' => $campaignA->id,
            'reg_code' => 'REG-2026-9202',
            'full_name' => 'User A2',
            'phone' => '0912000002',
            'status' => 'pending',
        ]);
        $regB1 = Registration::create([
            'campaign_id' => $campaignB->id,
            'reg_code' => 'REG-2026-9203',
            'full_name' => 'User B1',
            'phone' => '0912000003',
            'status' => 'pending',
        ]);

        $this->actingAs($editor)
            ->post('/admin/campaigns/'.$campaignA->id.'/registrations/bulk', [
                'action' => 'approve',
                'ids' => [$regA1->id, $regB1->id],
            ])
            ->assertRedirect();

        $this->assertSame('approved', $regA1->fresh()->status);
        $this->assertSame('pending', $regB1->fresh()->status);

        $this->actingAs($editor)
            ->post('/admin/campaigns/'.$campaignA->id.'/registrations/bulk', [
                'action' => 'reject',
                'ids' => [$regA2->id],
                'rejection_reason' => 'Không hợp lệ',
            ])
            ->assertRedirect();
        $this->assertSame('rejected', $regA2->fresh()->status);
        $this->assertSame('Không hợp lệ', $regA2->fresh()->rejection_reason);

        $this->actingAs($editor)
            ->post('/admin/campaigns/'.$campaignA->id.'/registrations/bulk', [
                'action' => 'delete',
                'ids' => [$regA1->id],
            ])
            ->assertRedirect();
        $this->assertSoftDeleted('registrations', ['id' => $regA1->id]);

        $this->actingAs($editor)
            ->post('/admin/campaigns/'.$campaignA->id.'/registrations/bulk', [
                'action' => 'force_delete',
                'ids' => [$regA1->id],
            ])
            ->assertForbidden();

        $this->actingAs($editor)
            ->post('/admin/campaigns/'.$campaignA->id.'/registrations/bulk', [
                'action' => 'restore',
                'ids' => [$regA1->id],
            ])
            ->assertRedirect();
        $this->assertNotSoftDeleted('registrations', ['id' => $regA1->id]);

        $regA1->delete();
        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaignA->id.'/registrations/bulk', [
                'action' => 'force_delete',
                'ids' => [$regA1->id],
            ])
            ->assertRedirect();
        $this->assertDatabaseMissing('registrations', ['id' => $regA1->id]);
    }

    public function test_admin_can_manually_create_view_and_update_registration(): void
    {
        $admin = $this->createUser('admin-crud-reg@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Quản trị hồ sơ',
            'slug' => 'quan-tri-ho-so',
            'status' => 'open',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'don_vi', 'label' => 'Đơn vị', 'type' => 'text', 'required' => false, 'options' => []],
            ],
        ]);

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/registrations', [
                'full_name' => 'Nguyen Thu Cong',
                'phone' => '0913000001',
                'email' => 'tc@example.com',
                'status' => 'approved',
                'extra' => ['don_vi' => 'Ban Hậu cần'],
            ])
            ->assertRedirect();

        $registration = Registration::where('phone', '0913000001')->firstOrFail();
        $this->assertSame('Ban Hậu cần', $registration->extra_data['don_vi']);

        $this->actingAs($admin)
            ->get('/admin/registrations/'.$registration->id)
            ->assertOk()
            ->assertSee('Nguyen Thu Cong')
            ->assertSee($registration->reg_code);

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$registration->id, [
                'full_name' => 'Nguyen Da Sua',
                'phone' => '0913000001',
                'email' => 'new@example.com',
                'status' => 'pending',
                'extra' => ['don_vi' => 'Ban Kỹ thuật'],
            ])
            ->assertRedirect();

        $fresh = $registration->fresh();
        $this->assertSame('Nguyen Da Sua', $fresh->full_name);
        $this->assertSame('pending', $fresh->status);
        $this->assertSame('Ban Kỹ thuật', $fresh->extra_data['don_vi']);
    }

    public function test_campaign_qr_and_duplicate_work(): void
    {
        $admin = $this->createUser('admin-share@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Hội nghị mùa xuân',
            'slug' => 'hoi-nghi-mua-xuan',
            'status' => 'open',
            'form_purpose' => 'event',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
            ],
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/qr.svg')
            ->assertOk()
            ->assertHeader('content-type', 'image/svg+xml');

        $download = $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/qr.svg?download=1')
            ->assertOk();
        $this->assertStringContainsString('qr-hoi-nghi-mua-xuan.svg', (string) $download->headers->get('content-disposition'));

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/duplicate')
            ->assertRedirect(route('admin.campaigns.index'));

        $copy = Campaign::where('slug', 'hoi-nghi-mua-xuan-ban-sao')->firstOrFail();
        $this->assertSame('draft', $copy->status);
        $this->assertSame('Hội nghị mùa xuân (Bản sao)', $copy->title);
        $this->assertSame($campaign->form_schema, $copy->form_schema);
    }

    public function test_rbac_protects_user_management_and_force_delete(): void
    {
        $superAdmin = $this->createUser('super@example.com', 'super_admin');
        $editor = $this->createUser('editor@example.com', 'editor');

        $campaign = Campaign::create([
            'created_by' => $superAdmin->id,
            'title' => 'Chiến dịch xóa',
            'slug' => 'chien-dich-xoa',
            'status' => 'draft',
        ]);
        $registration = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9301',
            'full_name' => 'Xóa thử',
            'phone' => '0914000001',
            'status' => 'pending',
        ]);
        $registration->delete();
        $campaign->delete();

        $this->actingAs($editor)->get('/admin/users')->assertForbidden();
        $this->actingAs($editor)->delete('/admin/campaigns/'.$campaign->id.'/force')->assertForbidden();
        $this->actingAs($editor)->delete('/admin/registrations/'.$registration->id.'/force')->assertForbidden();

        $this->actingAs($superAdmin)->get('/admin/users')->assertOk();

        $this->actingAs($superAdmin)->post('/admin/users', [
            'name' => 'Staff Mới',
            'email' => 'staff@example.com',
            'role' => 'editor',
            'password' => 'secret123',
            'password_confirmation' => 'secret123',
        ])->assertRedirect();
        $this->assertDatabaseHas('users', ['email' => 'staff@example.com', 'role' => 'editor']);

        $this->actingAs($superAdmin)->patch('/admin/users/'.$superAdmin->id, [
            'name' => 'Super Admin',
            'email' => 'super@example.com',
            'role' => 'editor',
        ])->assertSessionHasErrors('role');

        $this->actingAs($superAdmin)->delete('/admin/users/'.$superAdmin->id)
            ->assertSessionHasErrors('user');

        $this->actingAs($superAdmin)->delete('/admin/registrations/'.$registration->id.'/force')->assertRedirect();
        $this->assertDatabaseMissing('registrations', ['id' => $registration->id]);

        $this->actingAs($superAdmin)->delete('/admin/campaigns/'.$campaign->id.'/force')->assertRedirect();
        $this->assertDatabaseMissing('campaigns', ['id' => $campaign->id]);
    }

    public function test_profile_password_change_validates_current_password(): void
    {
        $editor = $this->createUser('profile@example.com', 'editor');

        $this->actingAs($editor)
            ->patch('/admin/profile/password', [
                'current_password' => 'wrong-pass',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertSessionHasErrors('current_password');

        $this->actingAs($editor)
            ->patch('/admin/profile/password', [
                'current_password' => 'password123',
                'password' => 'newpass123',
                'password_confirmation' => 'newpass123',
            ])
            ->assertRedirect();

        $this->assertTrue(Hash::check('newpass123', $editor->fresh()->password));
    }

    public function test_login_endpoint_is_rate_limited(): void
    {
        for ($i = 0; $i < 10; $i++) {
            $this->post(route('login.post'), [
                'email' => 'bruteforce@example.com',
                'password' => 'wrong',
            ])->assertStatus(302);
        }

        $this->post(route('login.post'), [
            'email' => 'bruteforce@example.com',
            'password' => 'wrong',
        ])->assertStatus(429);
    }
}
