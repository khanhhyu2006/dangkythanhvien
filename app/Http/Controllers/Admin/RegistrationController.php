<?php

namespace App\Http\Controllers\Admin;

use App\Exports\RegistrationTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\RegistrationImport;
use App\Mail\RegistrationReminderMail;
use App\Mail\RegistrationStatusChangedMail;
use App\Models\Campaign;
use App\Models\DocTemplate;
use App\Models\Registration;
use App\Services\MailSettingsService;
use App\Support\VietnameseDate;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class RegistrationController extends Controller
{
    public function index(Request $request, Campaign $campaign)
    {
        $status = $request->string('status')->toString();
        $search = $request->string('q')->toString();
        $checkin = $request->string('checkin')->toString();
        $registrations = $campaign->registrations()
            ->when($request->boolean('trash'), fn ($q) => $q->onlyTrashed())
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($checkin === 'checked_in', fn ($q) => $q->whereNotNull('checked_in_at'))
            ->when($checkin === 'not_checked_in', fn ($q) => $q->whereNull('checked_in_at'))
            ->when($search, fn ($q) => $q->where(fn ($s) => $s
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('reg_code', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('extra_data', 'like', "%{$search}%")))
            ->latest()->paginate(20)->withQueryString();
        $templates = DocTemplate::where(function ($query) use ($campaign) {
            $query->whereNull('campaign_id')->orWhere('campaign_id', $campaign->id);
        })->latest()->get();

        $counts = [
            'all' => $campaign->registrations()->count(),
            'pending' => $campaign->registrations()->where('status', 'pending')->count(),
            'approved' => $campaign->registrations()->where('status', 'approved')->count(),
            'rejected' => $campaign->registrations()->where('status', 'rejected')->count(),
            'checked_in' => $campaign->registrations()->whereNotNull('checked_in_at')->count(),
        ];

        return view('admin.registrations.index', compact('campaign', 'registrations', 'templates', 'status', 'search', 'checkin', 'counts'));
    }

    public function show(Registration $registration)
    {
        $campaign = $registration->campaign;
        $qrSvg = QrCode::format('svg')->size(150)->generate(url('/tra-cuu?ma='.$registration->reg_code));

        return view('admin.registrations.show', compact('registration', 'campaign', 'qrSvg'));
    }

    public function store(Request $request, Campaign $campaign)
    {
        $rules = [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('registrations', 'phone')->where(fn ($q) => $q
                    ->where('campaign_id', $campaign->id)
                    ->where('status', '!=', 'rejected')
                    ->whereNull('deleted_at')),
            ],
            'email' => ['nullable', 'email', 'max:150'],
            'note' => ['nullable', 'string', 'max:2000'],
            'status' => ['nullable', 'in:pending,approved,rejected'],
            'household_name' => ['nullable', 'string', 'max:150'],
            'extra' => ['nullable', 'array'],
        ];
        $attributes = [];
        foreach ($campaign->formFields() as $field) {
            if ($field['type'] === 'date' && ! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true)) {
                $rules['extra.'.$field['key']] = ['nullable', VietnameseDate::validationRule()];
                $attributes['extra.'.$field['key']] = $field['label'];
            }
        }
        $data = $request->validate($rules, [], $attributes);

        $extraData = $this->extractDynamicExtra($campaign, (array) ($data['extra'] ?? []), []);
        if (! empty($data['household_name'])) {
            $key = $campaign->isHouseholdMode() ? 'household_name' : 'team_name';
            $extraData[$key] = trim($data['household_name']);
        }

        $registration = DB::transaction(function () use ($campaign, $data, $extraData): Registration {
            $lockedCampaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();

            return $lockedCampaign->registrations()->create([
                'reg_code' => $this->generateCode($lockedCampaign),
                'full_name' => $data['full_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'note' => $data['note'] ?? null,
                'extra_data' => $extraData ?: null,
                'status' => $data['status'] ?? 'approved',
                'rejection_reason' => null,
            ]);
        });

        return back()->with('success', 'Đã thêm đăng ký thủ công ('.$registration->reg_code.').');
    }

    public function update(Request $request, Registration $registration)
    {
        $campaign = $registration->campaign;
        $rules = [
            'full_name' => ['required', 'string', 'max:150'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('registrations', 'phone')
                    ->ignore($registration->id)
                    ->where(fn ($q) => $q
                        ->where('campaign_id', $campaign->id)
                        ->where('status', '!=', 'rejected')
                        ->whereNull('deleted_at')),
            ],
            'email' => ['nullable', 'email', 'max:150'],
            'note' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', 'in:pending,approved,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
            'household_name' => ['nullable', 'string', 'max:150'],
            'extra' => ['nullable', 'array'],
            'members' => ['nullable', 'array'],
        ];
        $attributes = [];
        foreach ($campaign->formFields() as $field) {
            if ($field['type'] === 'date' && ! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true)) {
                $rules['extra.'.$field['key']] = ['nullable', VietnameseDate::validationRule()];
                $attributes['extra.'.$field['key']] = $field['label'];
            }
        }
        if ($campaign->hasMemberSection() && $request->has('members')) {
            foreach ($campaign->memberFields() as $memberField) {
                $memberRules = ['nullable'];
                if ($memberField['type'] === 'date') {
                    $memberRules[] = VietnameseDate::validationRule();
                } elseif ($memberField['type'] === 'number') {
                    $memberRules[] = 'numeric';
                } elseif ($memberField['type'] === 'email') {
                    $memberRules[] = 'email';
                } else {
                    $memberRules[] = 'string';
                }
                $rules['members.*.'.$memberField['key']] = $memberRules;
                $attributes['members.*.'.$memberField['key']] = $memberField['label'];
            }
        }
        $data = $request->validate($rules, [], $attributes);

        $existingExtra = is_array($registration->extra_data) ? $registration->extra_data : [];
        $extraData = $this->extractDynamicExtra($campaign, (array) ($data['extra'] ?? []), $existingExtra);
        if (array_key_exists('household_name', $data)) {
            $groupKey = $campaign->isHouseholdMode() ? 'household_name' : 'team_name';
            $groupValue = trim((string) ($data['household_name'] ?? ''));
            if ($groupValue !== '') {
                $extraData[$groupKey] = $groupValue;
            }
        }
        if ($campaign->hasMemberSection() && $request->has('members')) {
            $memberFields = $campaign->memberFields();
            $normalizedMembers = [];
            foreach (array_values((array) ($data['members'] ?? [])) as $member) {
                if (! is_array($member)) {
                    continue;
                }
                $hasAnyValue = false;
                foreach ($memberFields as $memberField) {
                    $mKey = $memberField['key'];
                    if (! array_key_exists($mKey, $member)) {
                        continue;
                    }
                    if ($memberField['type'] === 'date') {
                        $member[$mKey] = VietnameseDate::toStorage($member[$mKey] !== null ? (string) $member[$mKey] : null);
                    }
                    if ($member[$mKey] !== null && $member[$mKey] !== '') {
                        $hasAnyValue = true;
                    }
                }
                if ($hasAnyValue) {
                    $normalizedMembers[] = $member;
                }
            }
            $extraData['household_members'] = $normalizedMembers;
        }

        $rejectionReason = $data['status'] === 'rejected'
            ? (trim((string) ($data['rejection_reason'] ?? '')) ?: null)
            : null;

        $previousStatus = $registration->status;
        $registration->update([
            'full_name' => $data['full_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'note' => $data['note'] ?? null,
            'status' => $data['status'],
            'rejection_reason' => $rejectionReason,
            'extra_data' => $extraData ?: null,
        ]);

        $this->notifyStatusChange($registration, $previousStatus);

        return back()->with('success', 'Đã cập nhật hồ sơ đăng ký.');
    }

    public function status(Request $request, Registration $registration)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $previousStatus = $registration->status;
        $data['rejection_reason'] = $data['status'] === 'rejected'
            ? (trim((string) ($data['rejection_reason'] ?? '')) ?: null)
            : null;

        $registration->update($data);
        $this->notifyStatusChange($registration, $previousStatus);

        return back()->with('success', 'Đã cập nhật trạng thái.');
    }

    public function bulk(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'action' => ['required', 'in:approve,reject,delete,restore,force_delete'],
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
            'rejection_reason' => ['nullable', 'string', 'max:500'],
        ]);

        if ($data['action'] === 'force_delete' && ! $request->user()?->isSuperAdmin()) {
            abort(403, 'Bạn không có quyền xóa vĩnh viễn.');
        }

        $ids = array_values(array_unique(array_map('intval', $data['ids'])));
        $count = 0;

        if ($data['action'] === 'approve') {
            $items = $campaign->registrations()->whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $previousStatus = $item->status;
                $item->update(['status' => 'approved', 'rejection_reason' => null]);
                $this->notifyStatusChange($item, $previousStatus);
                $count++;
            }
            $message = "Đã duyệt {$count} hồ sơ.";
        } elseif ($data['action'] === 'reject') {
            $reason = trim((string) ($data['rejection_reason'] ?? '')) ?: null;
            $items = $campaign->registrations()->whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $previousStatus = $item->status;
                $item->update(['status' => 'rejected', 'rejection_reason' => $reason]);
                $this->notifyStatusChange($item, $previousStatus);
                $count++;
            }
            $message = "Đã từ chối {$count} hồ sơ.";
        } elseif ($data['action'] === 'delete') {
            $items = $campaign->registrations()->whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $item->delete();
                $count++;
            }
            $message = "Đã chuyển {$count} hồ sơ vào thùng rác.";
        } elseif ($data['action'] === 'restore') {
            $count = $campaign->registrations()->onlyTrashed()->whereIn('id', $ids)->restore();
            $message = "Đã khôi phục {$count} hồ sơ.";
        } else {
            $items = $campaign->registrations()->onlyTrashed()->whereIn('id', $ids)->get();
            foreach ($items as $item) {
                $this->deleteRegistrationFiles($item, $campaign);
                $item->forceDelete();
                $count++;
            }
            $message = "Đã xóa vĩnh viễn {$count} hồ sơ.";
        }

        return back()->with('success', $message);
    }

    public function destroy(Registration $registration)
    {
        $registration->delete();

        return back()->with('success', 'Đã xóa và chuyển vào thùng rác.');
    }

    public function restore(int $id)
    {
        $registration = Registration::withTrashed()->findOrFail($id);
        $registration->restore();

        return back()->with('success', 'Đã khôi phục đăng ký.');
    }

    public function forceDestroy(int $id)
    {
        $registration = Registration::onlyTrashed()->with('campaign')->findOrFail($id);
        if ($registration->campaign) {
            $this->deleteRegistrationFiles($registration, $registration->campaign);
        }
        $registration->forceDelete();

        return back()->with('success', 'Đã xóa vĩnh viễn hồ sơ đăng ký.');
    }

    public function importTemplate(Campaign $campaign)
    {
        return Excel::download(new RegistrationTemplateExport($campaign), "mau-nhap-{$campaign->slug}.xlsx");
    }

    public function import(Request $request, Campaign $campaign)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'default_status' => ['nullable', 'in:pending,approved'],
        ]);

        $sheets = Excel::toArray(new RegistrationImport, $request->file('file'));
        $rows = $sheets[0] ?? [];
        if (count($rows) <= 1) {
            return back()->withErrors(['file' => 'Tệp Excel không có dữ liệu để nhập.']);
        }

        $headerRow = array_map(fn ($v): string => mb_strtolower(trim((string) $v)), (array) array_shift($rows));
        $coreMap = [
            'họ và tên' => 'full_name',
            'họ tên' => 'full_name',
            'số điện thoại' => 'phone',
            'điện thoại' => 'phone',
            'sđt' => 'phone',
            'email' => 'email',
            'ghi chú' => 'note',
        ];
        $dynamicFields = [];
        foreach ($campaign->formFields() as $field) {
            if (! in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true) && $field['type'] !== 'file') {
                $dynamicFields[mb_strtolower(trim($field['label']))] = $field;
                $dynamicFields[mb_strtolower($field['key'])] = $field;
            }
        }

        $imported = 0;
        $skipped = 0;
        $defaultStatus = $request->input('default_status', 'approved');

        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $mappedCore = [];
            $extraData = [];

            foreach ($headerRow as $colIndex => $colName) {
                if ($colName === '') {
                    continue;
                }
                $cellValue = isset($row[$colIndex]) ? trim((string) $row[$colIndex]) : '';
                if (isset($coreMap[$colName])) {
                    $mappedCore[$coreMap[$colName]] = $cellValue;
                } elseif (isset($dynamicFields[$colName])) {
                    $field = $dynamicFields[$colName];
                    $extraData[$field['key']] = $field['type'] === 'date'
                        ? VietnameseDate::toStorage($cellValue)
                        : $cellValue;
                }
            }

            $fullName = $mappedCore['full_name'] ?? '';
            $phone = $mappedCore['phone'] ?? '';
            if ($fullName === '' || $phone === '') {
                $skipped++;

                continue;
            }

            $duplicate = $campaign->registrations()
                ->where('phone', $phone)
                ->where('status', '!=', 'rejected')
                ->exists();
            if ($duplicate) {
                $skipped++;

                continue;
            }

            DB::transaction(function () use ($campaign, $fullName, $phone, $mappedCore, $extraData, $defaultStatus): void {
                $lockedCampaign = Campaign::whereKey($campaign->id)->lockForUpdate()->firstOrFail();
                $lockedCampaign->registrations()->create([
                    'reg_code' => $this->generateCode($lockedCampaign),
                    'full_name' => $fullName,
                    'phone' => $phone,
                    'email' => ($mappedCore['email'] ?? '') !== '' ? $mappedCore['email'] : null,
                    'note' => ($mappedCore['note'] ?? '') !== '' ? $mappedCore['note'] : null,
                    'extra_data' => $extraData ?: null,
                    'status' => $defaultStatus,
                ]);
            });
            $imported++;
        }

        return back()->with('success', "Đã nhập {$imported} hồ sơ từ Excel".($skipped > 0 ? " (bỏ qua {$skipped} dòng thiếu thông tin hoặc trùng SĐT)." : '.'));
    }

    public function remind(Request $request, Campaign $campaign)
    {
        $registrations = $campaign->registrations()
            ->where('status', 'approved')
            ->whereNotNull('email')
            ->get();

        $sent = 0;
        foreach ($registrations as $registration) {
            if (is_string($registration->email) && filter_var($registration->email, FILTER_VALIDATE_EMAIL)) {
                if (MailSettingsService::dispatch($registration->email, new RegistrationReminderMail($registration))) {
                    $sent++;
                }
            }
        }

        $isSync = MailSettingsService::all()['mail_send_mode'] === 'sync';
        $message = $isSync
            ? "Đã gửi email nhắc lịch & vé QR cho {$sent} người đã duyệt."
            : "Đã xếp hàng gửi email nhắc lịch & vé QR cho {$sent} người đã duyệt.";

        return back()->with('success', $message);
    }

    /**
     * @param  array<string, mixed>  $input
     * @param  array<string, mixed>  $existing
     * @return array<string, mixed>
     */
    private function extractDynamicExtra(Campaign $campaign, array $input, array $existing): array
    {
        $coreKeys = ['full_name', 'phone', 'email', 'note'];
        $extra = $existing;

        foreach ($campaign->formFields() as $field) {
            $key = $field['key'];
            if (in_array($key, $coreKeys, true) || $field['type'] === 'file') {
                continue;
            }
            if (array_key_exists($key, $input)) {
                $extra[$key] = $field['type'] === 'date'
                    ? VietnameseDate::toStorage(is_string($input[$key]) ? $input[$key] : null)
                    : $input[$key];
            }
        }

        return $extra;
    }

    private function deleteRegistrationFiles(Registration $registration, Campaign $campaign): void
    {
        $extra = is_array($registration->extra_data) ? $registration->extra_data : [];
        foreach ($campaign->formFields() as $field) {
            if ($field['type'] !== 'file') {
                continue;
            }
            $path = $extra[$field['key']] ?? null;
            if (is_string($path) && $path !== '' && Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        }
    }

    private function notifyStatusChange(Registration $registration, string $previousStatus): void
    {
        if (! in_array($registration->status, ['approved', 'rejected'], true)) {
            return;
        }
        if ($registration->status === $previousStatus) {
            return;
        }
        if (! is_string($registration->email) || ! filter_var($registration->email, FILTER_VALIDATE_EMAIL)) {
            return;
        }

        if (! (bool) MailSettingsService::all()['mail_status_enabled']) {
            return;
        }

        MailSettingsService::dispatch($registration->email, new RegistrationStatusChangedMail($registration));
    }

    private function generateCode(Campaign $campaign): string
    {
        $year = now()->year;
        $last = Registration::withTrashed()->where('campaign_id', $campaign->id)->count();
        do {
            $code = 'REG-'.$year.'-'.str_pad((string) (++$last), 4, '0', STR_PAD_LEFT);
        } while (Registration::withTrashed()->where('reg_code', $code)->exists());

        return $code;
    }
}
