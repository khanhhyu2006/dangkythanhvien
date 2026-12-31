<?php

namespace Database\Seeders;

use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\User;
use App\Support\DocTemplatePresets;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $admin = User::updateOrCreate(
            ['email' => 'admin@smartlist.vn'],
            ['name' => 'Quản trị viên', 'password' => Hash::make('admin123'), 'role' => 'super_admin']
        );
        $campaign = Campaign::updateOrCreate(
            ['slug' => 'su-kien-chao-mung-2026'],
            [
                'created_by' => $admin->id,
                'title' => 'Sự kiện Chào mừng 2026',
                'description' => 'Đăng ký tham gia chương trình chào mừng năm mới.',
                'max_slots' => 200,
                'start_at' => now()->subDay(),
                'end_at' => now()->addMonths(2),
                'status' => 'open',
                'form_purpose' => 'event',
                'form_schema' => [
                    ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                    ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                    ['key' => 'ngay_sinh', 'label' => 'Ngày sinh', 'type' => 'date', 'required' => false, 'options' => []],
                    ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false, 'options' => []],
                    ['key' => 'note', 'label' => 'Ghi chú', 'type' => 'textarea', 'required' => false, 'options' => []],
                ],
            ]
        );

        $eventList = DocTemplatePresets::get('event', 'list');
        DocTemplate::updateOrCreate(
            ['campaign_id' => $campaign->id, 'name' => 'Danh sách điểm danh A4'],
            [
                'template_purpose' => 'event',
                'type' => 'list',
                'page_size' => $eventList['page_size'],
                'orientation' => $eventList['orientation'],
                'is_default' => true,
                'include_all_statuses' => true,
                'table_columns' => ['stt', 'reg_code', 'full_name', 'ngay_sinh', 'phone', 'checked_in_at', 'status', 'note'],
                'header_html' => $eventList['header_html'],
                'content_html' => $eventList['content_html'],
                'footer_html' => $eventList['footer_html'],
            ]
        );

        $eventCard = DocTemplatePresets::get('event', 'individual');
        DocTemplate::updateOrCreate(
            ['campaign_id' => $campaign->id, 'name' => $eventCard['name']],
            [
                'template_purpose' => 'event',
                'type' => 'individual',
                'page_size' => $eventCard['page_size'],
                'orientation' => $eventCard['orientation'],
                'is_default' => true,
                'include_all_statuses' => true,
                'table_columns' => [],
                'header_html' => $eventCard['header_html'],
                'content_html' => $eventCard['content_html'],
                'footer_html' => $eventCard['footer_html'],
            ]
        );
    }
}
