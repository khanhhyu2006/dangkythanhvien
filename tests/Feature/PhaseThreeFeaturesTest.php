<?php

namespace Tests\Feature;

use App\Mail\RegistrationStatusChangedMail;
use App\Mail\RegistrationSubmittedMail;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PhaseThreeFeaturesTest extends TestCase
{
    use RefreshDatabase;

    private function createAdmin(string $email = 'admin-p3@example.com'): User
    {
        return User::create([
            'name' => 'Admin Phase 3',
            'email' => $email,
            'password' => Hash::make('password123'),
            'role' => 'super_admin',
        ]);
    }

    public function test_public_registration_queues_confirmation_email_only_when_email_provided(): void
    {
        Mail::fake();
        $admin = $this->createAdmin('admin-mail-sub@example.com');
        Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Sự kiện gửi mail',
            'slug' => 'su-kien-gui-mail',
            'status' => 'open',
        ]);

        $this->post('/dang-ky/su-kien-gui-mail', [
            'full_name' => 'Co Email',
            'phone' => '0921000001',
            'email' => 'coemail@example.com',
        ])->assertRedirect();

        Mail::assertQueued(RegistrationSubmittedMail::class, function (RegistrationSubmittedMail $mail): bool {
            return $mail->hasTo('coemail@example.com');
        });

        Mail::fake();

        $this->post('/dang-ky/su-kien-gui-mail', [
            'full_name' => 'Khong Email',
            'phone' => '0921000002',
        ])->assertRedirect();

        Mail::assertNothingQueued();
    }

    public function test_status_change_and_bulk_actions_queue_status_emails(): void
    {
        Mail::fake();
        $admin = $this->createAdmin('admin-mail-status@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Duyệt gửi mail',
            'slug' => 'duyet-gui-mail',
            'status' => 'open',
        ]);

        $reg1 = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9501',
            'full_name' => 'User One',
            'phone' => '0922000001',
            'email' => 'one@example.com',
            'status' => 'pending',
        ]);
        $reg2 = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9502',
            'full_name' => 'User Two',
            'phone' => '0922000002',
            'email' => 'two@example.com',
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch('/admin/registrations/'.$reg1->id.'/status', [
                'status' => 'rejected',
                'rejection_reason' => 'Thông tin chưa đầy đủ',
            ])
            ->assertRedirect();

        Mail::assertQueued(RegistrationStatusChangedMail::class, function (RegistrationStatusChangedMail $mail): bool {
            return $mail->hasTo('one@example.com')
                && str_contains($mail->render(), 'Thông tin chưa đầy đủ');
        });

        $this->actingAs($admin)
            ->post('/admin/campaigns/'.$campaign->id.'/registrations/bulk', [
                'action' => 'approve',
                'ids' => [$reg1->id, $reg2->id],
            ])
            ->assertRedirect();

        Mail::assertQueuedCount(3);
    }

    public function test_qr_checkin_handles_code_url_duplicates_statuses_and_filters(): void
    {
        $admin = $this->createAdmin('admin-checkin@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Sự kiện Check-in',
            'slug' => 'su-kien-checkin',
            'status' => 'open',
        ]);

        $approved = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9601',
            'full_name' => 'Nguyen Approved',
            'phone' => '0923000001',
            'status' => 'approved',
        ]);
        $pending = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9602',
            'full_name' => 'Nguyen Pending',
            'phone' => '0923000002',
            'status' => 'pending',
        ]);
        $rejected = Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9603',
            'full_name' => 'Nguyen Rejected',
            'phone' => '0923000003',
            'status' => 'rejected',
        ]);

        $this->actingAs($admin)
            ->postJson('/admin/campaigns/'.$campaign->id.'/checkin', [
                'code' => 'http://localhost/tra-cuu?ma=REG-2026-9601',
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->assertNotNull($approved->fresh()->checked_in_at);
        $this->assertSame($admin->id, $approved->fresh()->checked_in_by);

        $this->actingAs($admin)
            ->postJson('/admin/campaigns/'.$campaign->id.'/checkin', [
                'code' => 'REG-2026-9601',
            ])
            ->assertStatus(409)
            ->assertJson(['already_checked_in' => true]);

        $this->actingAs($admin)
            ->postJson('/admin/campaigns/'.$campaign->id.'/checkin', [
                'code' => 'REG-2026-9603',
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson('/admin/campaigns/'.$campaign->id.'/checkin', [
                'code' => 'REG-2026-9602',
            ])
            ->assertStatus(422);

        $this->actingAs($admin)
            ->postJson('/admin/campaigns/'.$campaign->id.'/checkin', [
                'code' => 'REG-2026-9602',
                'allow_pending' => true,
            ])
            ->assertOk()
            ->assertJson(['ok' => true]);

        $this->actingAs($admin)
            ->delete('/admin/registrations/'.$pending->id.'/checkin')
            ->assertRedirect();
        $this->assertNull($pending->fresh()->checked_in_at);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations?checkin=checked_in')
            ->assertOk()
            ->assertSee('Nguyen Approved')
            ->assertDontSee('Nguyen Pending');

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/registrations?checkin=not_checked_in')
            ->assertOk()
            ->assertSee('Nguyen Pending')
            ->assertDontSee('Nguyen Approved');
    }

    public function test_dashboard_and_campaign_survey_report_calculate_metrics_correctly(): void
    {
        $admin = $this->createAdmin('admin-report@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Khảo sát tổng hợp',
            'slug' => 'khao-sat-tong-hop',
            'status' => 'open',
            'max_slots' => 10,
            'form_purpose' => 'survey',
            'form_schema' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'satisfaction', 'label' => 'Mức độ hài lòng', 'type' => 'rating', 'required' => true, 'options' => ['1', '2', '3', '4', '5']],
                ['key' => 'criteria', 'label' => 'Đánh giá tiêu chí', 'type' => 'likert', 'required' => true, 'options' => ['Chất lượng', 'Phục vụ']],
                ['key' => 'liked', 'label' => 'Điểm thích', 'type' => 'checkbox', 'required' => false, 'options' => ['Nhanh', 'Rõ ràng']],
            ],
        ]);

        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9701',
            'full_name' => 'Survey 1',
            'phone' => '0924000001',
            'status' => 'approved',
            'checked_in_at' => now(),
            'extra_data' => [
                'satisfaction' => 5,
                'criteria' => [0 => 5, 1 => 3],
                'liked' => ['Nhanh', 'Rõ ràng'],
            ],
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9702',
            'full_name' => 'Survey 2',
            'phone' => '0924000002',
            'status' => 'approved',
            'extra_data' => [
                'satisfaction' => 4,
                'criteria' => [0 => 4, 1 => 5],
                'liked' => ['Nhanh'],
            ],
        ]);

        $this->actingAs($admin)
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Tổng quan hệ thống')
            ->assertSee('Khảo sát tổng hợp');

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/report')
            ->assertOk()
            ->assertSee('4.5/5')
            ->assertSee('Chất lượng')
            ->assertSee('Phục vụ')
            ->assertSee('4/5')
            ->assertSee('Nhanh')
            ->assertSee('2 (100%)')
            ->assertSee('1 (50%)');
    }

    public function test_list_template_preview_includes_checked_in_at_column(): void
    {
        $admin = $this->createAdmin('admin-checkin-col@example.com');
        $campaign = Campaign::create([
            'created_by' => $admin->id,
            'title' => 'Mẫu xuất Check-in',
            'slug' => 'mau-xuat-checkin',
            'status' => 'open',
        ]);
        $template = DocTemplate::create([
            'campaign_id' => $campaign->id,
            'name' => 'Danh sách có Check-in',
            'type' => 'list',
            'page_size' => 'A4',
            'orientation' => 'portrait',
            'include_all_statuses' => true,
            'table_columns' => ['stt', 'reg_code', 'full_name', 'checked_in_at'],
            'content_html' => '{{bang_danh_sach}}',
        ]);
        $checkedAt = now()->setDate(2026, 12, 21)->setTime(9, 30);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9801',
            'full_name' => 'Khach Da Checkin',
            'phone' => '0925000001',
            'status' => 'approved',
            'checked_in_at' => $checkedAt,
        ]);
        Registration::create([
            'campaign_id' => $campaign->id,
            'reg_code' => 'REG-2026-9802',
            'full_name' => 'Khach Chua Checkin',
            'phone' => '0925000002',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get('/admin/campaigns/'.$campaign->id.'/preview/'.$template->id)
            ->assertOk()
            ->assertSee('Check-in')
            ->assertSee('21/12/2026 09:30')
            ->assertSee('Chưa check-in');
    }
}
