<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\Campaign;
use App\Models\DocTemplate;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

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
            ]
        );
        DocTemplate::updateOrCreate(
            ['campaign_id' => $campaign->id, 'name' => 'Danh sách điểm danh A4'],
            [
                'type' => 'list',
                'page_size' => 'A4',
                'orientation' => 'portrait',
                'is_default' => true,
                'content_html' => '<h1 style="text-align:center">{{ten_dot_dang_ky}}</h1><p style="text-align:center">Ngày xuất: {{ngay_xuat}}</p>{{bang_danh_sach}}',
            ]
        );
    }
}
