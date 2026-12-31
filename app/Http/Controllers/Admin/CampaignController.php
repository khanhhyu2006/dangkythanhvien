<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Campaign;
use App\Models\DocTemplate;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class CampaignController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->toString();
        $status = $request->string('status')->toString();

        $campaigns = Campaign::query()
            ->when($search, fn ($q) => $q->where(fn ($s) => $s
                ->where('title', 'like', "%{$search}%")
                ->orWhere('slug', 'like', "%{$search}%")
                ->orWhere('description', 'like', "%{$search}%")))
            ->when($status, fn ($q) => $q->where('status', $status))
            ->withCount([
                'registrations',
                'registrations as active_registrations_count' => fn ($q) => $q->where('status', '!=', 'rejected'),
            ])
            ->with(['templates' => fn ($query) => $query->latest()])
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $globalDefaultTemplate = DocTemplate::whereNull('campaign_id')->where('type', 'list')->where('is_default', true)->first()
            ?? DocTemplate::whereNull('campaign_id')->where('type', 'list')->latest()->first()
            ?? DocTemplate::whereNull('campaign_id')->latest()->first();

        return view('admin.campaigns.index', compact('campaigns', 'globalDefaultTemplate', 'search', 'status'));
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => ['required', 'max:200'],
            'slug' => ['nullable', 'string', 'max:220'],
            'description' => ['nullable'],
            'max_slots' => ['nullable', 'integer', 'min:1'],
            'start_at' => ['nullable', 'string', 'max:20'],
            'end_at' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:draft,open,closed'],
            'form_purpose' => ['nullable', 'in:custom,event,member,household,survey,competition,other'],
            'form_schema' => ['nullable', 'string', 'max:20000'],
            'registration_mode' => ['nullable', 'in:individual,household,custom'],
            'member_fields' => ['nullable', 'string', 'max:20000'],
        ]);
        $data['start_at'] = $this->normalizeDateTime($request->input('start_at'), 'start_at');
        $data['end_at'] = $this->normalizeDateTime($request->input('end_at'), 'end_at');
        $this->validateDateRange($data);
        $data['form_schema'] = $this->decodeFormSchema($request->input('form_schema'));
        $data['member_fields'] = $this->decodeFormSchema($request->input('member_fields'));
        $data['registration_mode'] = $request->input('registration_mode', 'individual');
        $data['form_purpose'] = $request->input('form_purpose', 'event');
        if ($data['registration_mode'] === 'custom') {
            $data['form_schema'] = $this->decodeFormSchema($request->input('form_schema')) ?? [];
        } elseif (! $data['form_schema']) {
            $data['form_schema'] = $this->purposePresetFields($data['form_purpose']);
        }
        if ($data['registration_mode'] === 'household' && ! $data['member_fields']) {
            $data['member_fields'] = $this->householdMemberPreset();
        }
        if ($data['form_purpose'] === 'competition' && ! $data['member_fields']) {
            $data['member_fields'] = $this->competitionMemberPreset();
        }
        $rawSlug = trim((string) ($data['slug'] ?? ''));
        if ($rawSlug !== '') {
            $slug = Str::slug($rawSlug) ?: 'chien-dich';
            if (Campaign::withTrashed()->where('slug', $slug)->exists()) {
                throw ValidationException::withMessages([
                    'slug' => 'Đường dẫn này đã được sử dụng.',
                ]);
            }
            $data['slug'] = $slug;
        } else {
            $baseSlug = Str::slug($data['title']) ?: 'chien-dich';
            $data['slug'] = $this->generateUniqueSlug($baseSlug);
        }
        $data['created_by'] = auth()->id();
        $campaign = Campaign::create($data);

        return redirect()->route('admin.campaigns.registrations', $campaign)->with('success', 'Đã tạo đợt đăng ký.');
    }

    public function update(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'title' => ['required', 'max:200'],
            'slug' => ['required', 'string', 'max:220'],
            'description' => ['nullable'],
            'max_slots' => ['nullable', 'integer', 'min:1'],
            'start_at' => ['nullable', 'string', 'max:20'],
            'end_at' => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:draft,open,closed'],
            'form_purpose' => ['nullable', 'in:custom,event,member,household,survey,competition,other'],
            'form_schema' => ['nullable', 'string', 'max:20000'],
            'registration_mode' => ['nullable', 'in:individual,household,custom'],
            'member_fields' => ['nullable', 'string', 'max:20000'],
        ]);
        $slug = Str::slug($data['slug']) ?: Str::slug($data['title']) ?: 'chien-dich';
        if (Campaign::withTrashed()->where('id', '!=', $campaign->id)->where('slug', $slug)->exists()) {
            throw ValidationException::withMessages([
                'slug' => 'Đường dẫn này đã được sử dụng.',
            ]);
        }
        $data['slug'] = $slug;
        $data['start_at'] = $this->normalizeDateTime($request->input('start_at'), 'start_at');
        $data['end_at'] = $this->normalizeDateTime($request->input('end_at'), 'end_at');
        $this->validateDateRange($data);
        $data['form_schema'] = $this->decodeFormSchema($request->input('form_schema'));
        $data['member_fields'] = $this->decodeFormSchema($request->input('member_fields'));
        $data['registration_mode'] = $request->input('registration_mode', $campaign->registration_mode);
        $data['form_purpose'] = $request->input('form_purpose', $campaign->form_purpose ?: 'event');
        if ($data['registration_mode'] === 'custom') {
            $data['form_schema'] = $this->decodeFormSchema($request->input('form_schema')) ?? [];
        } elseif (! $data['form_schema']) {
            $data['form_schema'] = $this->purposePresetFields($data['form_purpose']);
        }
        if ($data['registration_mode'] === 'household' && ! $data['member_fields']) {
            $data['member_fields'] = $this->householdMemberPreset();
        }
        if ($data['form_purpose'] === 'competition' && ! $data['member_fields']) {
            $data['member_fields'] = $this->competitionMemberPreset();
        }
        $campaign->update($data);

        return back()->with('success', 'Đã cập nhật đợt đăng ký.');
    }

    public function destroy(Campaign $campaign)
    {
        $campaign->delete();

        return back()->with('success', 'Đã chuyển đợt đăng ký vào thùng rác.');
    }

    public function restore(int $id)
    {
        $campaign = Campaign::withTrashed()->findOrFail($id);
        $campaign->restore();

        return back()->with('success', 'Đã khôi phục chiến dịch.');
    }

    public function trash()
    {
        $campaigns = Campaign::onlyTrashed()->withCount('registrations')->latest()->paginate(12);

        return view('admin.campaigns.trash', compact('campaigns'));
    }

    public function qr(Request $request, Campaign $campaign)
    {
        $svg = QrCode::format('svg')->size(320)->generate(route('public.register', $campaign->slug));
        $response = response($svg)->header('Content-Type', 'image/svg+xml');
        if ($request->boolean('download')) {
            $response->header('Content-Disposition', 'attachment; filename="qr-'.$campaign->slug.'.svg"');
        }

        return $response;
    }

    public function duplicate(Campaign $campaign)
    {
        $baseSlug = Str::slug($campaign->slug.'-ban-sao');
        $slug = $baseSlug;
        $counter = 2;
        while (Campaign::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        Campaign::create([
            'created_by' => auth()->id(),
            'title' => $campaign->title.' (Bản sao)',
            'slug' => $slug,
            'description' => $campaign->description,
            'max_slots' => $campaign->max_slots,
            'start_at' => $campaign->start_at,
            'end_at' => $campaign->end_at,
            'status' => 'draft',
            'form_purpose' => $campaign->form_purpose,
            'registration_mode' => $campaign->registration_mode,
            'member_fields' => $campaign->member_fields,
            'form_schema' => $campaign->form_schema,
        ]);

        return redirect()->route('admin.campaigns.index')->with('success', 'Đã nhân bản chiến dịch ở trạng thái nháp.');
    }

    public function forceDestroy(int $id)
    {
        $campaign = Campaign::onlyTrashed()
            ->with(['registrations' => fn ($q) => $q->withTrashed()])
            ->findOrFail($id);

        $fileKeys = array_column(
            array_filter($campaign->formFields(), fn (array $field): bool => $field['type'] === 'file'),
            'key'
        );

        if ($fileKeys !== []) {
            foreach ($campaign->registrations as $registration) {
                $extra = is_array($registration->extra_data) ? $registration->extra_data : [];
                foreach ($fileKeys as $key) {
                    $path = $extra[$key] ?? null;
                    if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
                        Storage::disk('public')->delete($path);
                    }
                }
            }
        }

        $campaign->forceDelete();

        return back()->with('success', 'Đã xóa vĩnh viễn chiến dịch.');
    }

    private function generateUniqueSlug(string $baseSlug): string
    {
        $slug = $baseSlug;
        $counter = 2;
        while (Campaign::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.$counter++;
        }

        return $slug;
    }

    private function normalizeDateTime(?string $value, string $field): ?string
    {
        $value = trim((string) $value);
        if ($value === '') {
            return null;
        }

        $formats = ['d/m/Y H:i', 'd/m/Y', 'Y-m-d H:i', 'Y-m-d'];
        foreach ($formats as $format) {
            $date = Carbon::createFromFormat($format, $value);
            $errors = Carbon::getLastErrors();
            if ($date !== false && (! is_array($errors) || ($errors['warning_count'] === 0 && $errors['error_count'] === 0))) {
                return $format === 'd/m/Y' || $format === 'Y-m-d'
                    ? $date->format('Y-m-d 00:00')
                    : $date->format('Y-m-d H:i');
            }
        }

        throw ValidationException::withMessages([
            $field => 'Thời gian không hợp lệ. Nhập theo định dạng dd/mm/yyyy HH:mm.',
        ]);
    }

    private function validateDateRange(array $data): void
    {
        if (! $data['start_at'] || ! $data['end_at']) {
            return;
        }

        $start = Carbon::createFromFormat('Y-m-d H:i', $data['start_at']);
        $end = Carbon::createFromFormat('Y-m-d H:i', $data['end_at']);
        if ($start !== false && $end !== false && $end->lt($start)) {
            throw ValidationException::withMessages([
                'end_at' => 'Thời gian kết thúc phải sau hoặc bằng thời gian bắt đầu.',
            ]);
        }
    }

    private function householdMemberPreset(): array
    {
        return [
            ['key' => 'full_name', 'label' => 'Họ tên', 'type' => 'text', 'required' => true, 'options' => []],
            ['key' => 'birth_year', 'label' => 'Năm sinh', 'type' => 'number', 'required' => false, 'options' => []],
            ['key' => 'relation', 'label' => 'Quan hệ', 'type' => 'text', 'required' => true, 'options' => []],
            ['key' => 'phone', 'label' => 'SĐT riêng', 'type' => 'tel', 'required' => false, 'options' => []],
        ];
    }

    private function competitionMemberPreset(): array
    {
        return [
            ['key' => 'full_name', 'label' => 'Họ tên', 'type' => 'text', 'required' => true, 'options' => []],
            ['key' => 'birth_year', 'label' => 'Năm sinh', 'type' => 'number', 'required' => false, 'options' => []],
            ['key' => 'identity_code', 'label' => 'SĐT / Mã định danh', 'type' => 'text', 'required' => false, 'options' => []],
            ['key' => 'role', 'label' => 'Vai trò', 'type' => 'text', 'required' => false, 'options' => []],
        ];
    }

    private function purposePresetFields(string $purpose): array
    {
        $common = [
            ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
            ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
        ];

        return match ($purpose) {
            'event' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'options' => []],
                ['key' => 'organization', 'label' => 'Đơn vị / Công ty / Trường lớp', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'companions', 'label' => 'Số lượng người đi kèm', 'type' => 'number', 'required' => false, 'options' => []],
                ['key' => 'session', 'label' => 'Khung giờ / Ca tham gia', 'type' => 'select', 'required' => true, 'options' => ['Sáng', 'Chiều', 'Cả ngày']],
                ['key' => 'meal', 'label' => 'Nhu cầu ăn uống', 'type' => 'radio', 'required' => false, 'options' => ['Ăn thường', 'Ăn chay', 'Dị ứng']],
                ['key' => 'transport', 'label' => 'Phương tiện di chuyển', 'type' => 'radio', 'required' => false, 'options' => ['Tự túc', 'Xe đưa đón']],
            ],
            'member' => [
                ['key' => 'portrait', 'label' => 'Ảnh chân dung', 'type' => 'file', 'required' => false, 'options' => []],
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'birth_date', 'label' => 'Ngày tháng năm sinh', 'type' => 'date', 'required' => true, 'options' => []],
                ['key' => 'gender', 'label' => 'Giới tính', 'type' => 'radio', 'required' => false, 'options' => ['Nam', 'Nữ', 'Khác']],
                ['key' => 'phone', 'label' => 'Số điện thoại', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => true, 'options' => []],
                ['key' => 'address', 'label' => 'Địa chỉ hiện tại / Khu vực', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'department', 'label' => 'Ban / Bộ phận mong muốn tham gia', 'type' => 'select', 'required' => true, 'options' => ['Truyền thông', 'Sự kiện', 'Kỹ thuật', 'Hậu cần']],
                ['key' => 'skills', 'label' => 'Kỹ năng / Kinh nghiệm nổi bật', 'type' => 'textarea', 'required' => false, 'options' => []],
                ['key' => 'rules_commitment', 'label' => 'Cam kết tham gia nội quy', 'type' => 'checkbox', 'required' => true, 'options' => []],
            ],
            'household' => [
                ...$common,
                ['key' => 'identity_code', 'label' => 'Số CCCD / Mã định danh chủ hộ', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'address', 'label' => 'Địa chỉ / Số nhà / Số phòng - Tầng', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'household_size', 'label' => 'Tổng số nhân khẩu trong hộ', 'type' => 'number', 'required' => true, 'options' => []],
                ['key' => 'residence_status', 'label' => 'Tình trạng cư trú', 'type' => 'radio', 'required' => true, 'options' => ['Thường trú', 'Tạm trú']],
                ['key' => 'note', 'label' => 'Ghi chú', 'type' => 'textarea', 'required' => false, 'options' => []],
            ],
            'custom' => [
                ['key' => 'full_name', 'label' => 'Họ và tên', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone_or_email', 'label' => 'Số điện thoại / Email', 'type' => 'text', 'required' => true, 'options' => []],
            ],
            'survey' => [
                ['key' => 'respondent', 'label' => 'Thông tin người trả lời', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'age_group', 'label' => 'Nhóm đối tượng / Độ tuổi', 'type' => 'select', 'required' => false, 'options' => ['Dưới 18', '18-24', '25-34', '35-44', '45-54', 'Trên 55']],
                ['key' => 'satisfaction', 'label' => 'Mức độ hài lòng chung', 'type' => 'rating', 'required' => true, 'options' => ['1', '2', '3', '4', '5']],
                ['key' => 'criteria', 'label' => 'Đánh giá chi tiết từng tiêu chí', 'type' => 'likert', 'required' => true, 'options' => ['Chất lượng dịch vụ', 'Thái độ phục vụ', 'Giá trị mang lại']],
                ['key' => 'liked', 'label' => 'Điểm bạn thích nhất / Cần cải thiện', 'type' => 'checkbox', 'required' => false, 'options' => ['Điểm bạn thích nhất', 'Cần cải thiện']],
                ['key' => 'feedback', 'label' => 'Ý kiến đóng góp khác', 'type' => 'textarea', 'required' => false, 'options' => []],
            ],
            'competition' => [
                ['key' => 'registration_type', 'label' => 'Hình thức đăng ký', 'type' => 'radio', 'required' => true, 'options' => ['Cá nhân', 'Đồng đội']],
                ['key' => 'team_name', 'label' => 'Tên đội / Nhóm', 'type' => 'text', 'required' => false, 'options' => []],
                ['key' => 'full_name', 'label' => 'Họ và tên người đại diện / Đội trưởng', 'type' => 'text', 'required' => true, 'options' => []],
                ['key' => 'phone', 'label' => 'Số điện thoại liên hệ (Zalo)', 'type' => 'tel', 'required' => true, 'options' => []],
                ['key' => 'category', 'label' => 'Hạng mục / Nội dung thi đấu', 'type' => 'select', 'required' => true, 'options' => ['Đơn nam', 'Đơn nữ', 'Đôi nam nữ', 'Bảng A', 'Bảng B']],
                ['key' => 'uniform_size', 'label' => 'Size áo đồng phục', 'type' => 'select', 'required' => false, 'options' => ['S', 'M', 'L', 'XL', 'XXL']],
                ['key' => 'health_commitment', 'label' => 'Xác nhận sức khỏe & tuân thủ điều lệ', 'type' => 'checkbox', 'required' => true, 'options' => []],
            ],
            default => [
                ...$common,
                ['key' => 'email', 'label' => 'Email', 'type' => 'email', 'required' => false, 'options' => []],
                ['key' => 'note', 'label' => 'Ghi chú', 'type' => 'textarea', 'required' => false, 'options' => []],
            ],
        };
    }

    private function decodeFormSchema(?string $json): ?array
    {
        if (! $json) {
            return null;
        }
        $fields = json_decode($json, true);
        if (! is_array($fields)) {
            return null;
        }

        $normalized = array_values(array_filter(array_map(function ($field) {
            if (! is_array($field) || empty($field['key']) || empty($field['label'])) {
                return null;
            }
            $key = preg_replace('/[^a-zA-Z0-9_]/', '_', (string) $field['key']);

            return [
                'key' => $key,
                'label' => trim((string) $field['label']),
                'type' => in_array($field['type'] ?? 'text', ['text', 'textarea', 'email', 'tel', 'number', 'date', 'time', 'select', 'radio', 'checkbox', 'file', 'rating', 'likert'], true)
                    ? $field['type'] : 'text',
                'required' => (bool) ($field['required'] ?? false),
                'options' => array_values(array_filter(array_map('trim', (array) ($field['options'] ?? [])))),
            ];
        }, $fields)));
        $unique = [];
        foreach ($normalized as $field) {
            if (isset($unique[$field['key']])) {
                continue;
            }
            $unique[$field['key']] = $field;
        }

        return array_values($unique);
    }
}
