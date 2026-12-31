@extends('layouts.admin')
@section('title','Danh sách đăng ký')
@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.campaigns.index') }}" class="text-sm text-indigo-600">← Chiến dịch</a>
        <h1 class="mt-2 text-3xl font-bold">{{ $campaign->title }}</h1>
    </div>
    @if(!request()->boolean('trash'))
        <div class="grid w-full grid-cols-2 gap-2 sm:flex sm:w-auto sm:flex-wrap">
            <button type="button" id="copyCampaignLinkBtn" data-url="{{ route('public.register', $campaign->slug) }}" class="rounded-xl border border-indigo-200 bg-white px-3 py-2.5 text-center text-xs font-semibold text-indigo-700 hover:bg-indigo-50 sm:px-4 sm:text-sm">Chép link ĐK</button>
            <a href="{{ route('admin.campaigns.checkin', $campaign) }}" class="rounded-xl border border-emerald-300 bg-emerald-50 px-3 py-2.5 text-center text-xs font-semibold text-emerald-700 sm:px-4 sm:text-sm">Check-in QR</a>
            <a href="{{ route('admin.campaigns.report', $campaign) }}" class="rounded-xl border bg-white px-3 py-2.5 text-center text-xs font-semibold text-slate-700 sm:px-4 sm:text-sm">Báo cáo</a>
            <form method="POST" action="{{ route('admin.campaigns.registrations.remind', $campaign) }}" onsubmit="return confirm('Gửi email nhắc lịch & mã QR cho tất cả hồ sơ đã duyệt có email?')" class="contents sm:block">
                @csrf
                <button class="rounded-xl border border-amber-300 bg-amber-50 px-3 py-2.5 text-center text-xs font-semibold text-amber-800 hover:bg-amber-100 sm:px-4 sm:text-sm">Gửi nhắc lịch</button>
            </form>
            <button type="button" onclick="document.getElementById('importRegistrationsDialog').showModal()" class="rounded-xl border border-slate-300 bg-white px-3 py-2.5 text-center text-xs font-semibold text-slate-700 hover:bg-slate-50 sm:px-4 sm:text-sm">Nhập Excel</button>
            <button type="button" onclick="document.getElementById('manualRegistrationDialog').showModal()" class="rounded-xl bg-indigo-600 px-3 py-2.5 text-center text-xs font-semibold text-white sm:px-4 sm:text-sm">+ Thêm đăng ký</button>
        </div>
    @endif
</div>

@if(!request()->boolean('trash'))
    <div class="mb-4 flex gap-2 overflow-x-auto pb-1 text-xs sm:flex-wrap sm:text-sm">
        <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="whitespace-nowrap rounded-full border px-3.5 py-1.5 font-medium {{ $status === '' && $checkin === '' ? 'border-slate-900 bg-slate-900 text-white' : 'bg-white text-slate-700 hover:bg-slate-50' }}">Tất cả ({{ $counts['all'] }})</a>
        <a href="{{ route('admin.campaigns.registrations', [$campaign, 'status' => 'pending']) }}" class="whitespace-nowrap rounded-full border px-3.5 py-1.5 font-medium {{ $status === 'pending' ? 'border-amber-500 bg-amber-500 text-white' : 'border-amber-200 bg-amber-50 text-amber-800 hover:bg-amber-100' }}">Chờ duyệt ({{ $counts['pending'] }})</a>
        <a href="{{ route('admin.campaigns.registrations', [$campaign, 'status' => 'approved']) }}" class="whitespace-nowrap rounded-full border px-3.5 py-1.5 font-medium {{ $status === 'approved' ? 'border-emerald-600 bg-emerald-600 text-white' : 'border-emerald-200 bg-emerald-50 text-emerald-800 hover:bg-emerald-100' }}">Đã duyệt ({{ $counts['approved'] }})</a>
        <a href="{{ route('admin.campaigns.registrations', [$campaign, 'status' => 'rejected']) }}" class="whitespace-nowrap rounded-full border px-3.5 py-1.5 font-medium {{ $status === 'rejected' ? 'border-red-600 bg-red-600 text-white' : 'border-red-200 bg-red-50 text-red-700 hover:bg-red-100' }}">Từ chối ({{ $counts['rejected'] }})</a>
        <a href="{{ route('admin.campaigns.registrations', [$campaign, 'checkin' => 'checked_in']) }}" class="whitespace-nowrap rounded-full border px-3.5 py-1.5 font-medium {{ $checkin === 'checked_in' ? 'border-indigo-600 bg-indigo-600 text-white' : 'border-indigo-200 bg-indigo-50 text-indigo-700 hover:bg-indigo-100' }}">Đã check-in ({{ $counts['checked_in'] }})</a>
    </div>
@endif

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="mb-5 flex flex-wrap items-center gap-3">
    <form class="flex flex-wrap gap-2" method="GET">
        <input name="q" value="{{ $search }}" placeholder="Tìm tên, SĐT, mã đăng ký..." class="rounded-lg border bg-white px-4 py-2 text-sm">
        <select name="status" class="rounded-lg border bg-white px-3 py-2 text-sm">
            <option value="">Tất cả trạng thái</option>
            @foreach(['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối'] as $key=>$label)
                <option value="{{ $key }}" @selected($status==$key)>{{ $label }}</option>
            @endforeach
        </select>
        <select name="checkin" class="rounded-lg border bg-white px-3 py-2 text-sm">
            <option value="">Tất cả check-in</option>
            <option value="checked_in" @selected($checkin === 'checked_in')>Đã check-in</option>
            <option value="not_checked_in" @selected($checkin === 'not_checked_in')>Chưa check-in</option>
        </select>
        <button class="rounded-lg bg-slate-900 px-4 py-2 text-sm font-semibold text-white">Lọc</button>
    </form>
    <div class="ml-auto flex flex-wrap items-center gap-2">
        <details class="rounded-lg border bg-white px-3 py-1.5 text-sm">
            <summary class="cursor-pointer font-semibold text-slate-700">Xuất danh sách (PDF / Word / Excel)</summary>
            <div class="mt-2 flex flex-wrap items-center gap-2 pb-1">
                @if($templates->isNotEmpty())
                    <select id="templateSelector" class="rounded-lg border bg-white px-3 py-1.5 text-xs">
                        @foreach($templates as $template)
                            <option value="{{ $template->id }}">{{ $template->name }} ({{ $template->type === 'individual' ? 'Từng cá nhân' : 'Danh sách' }})</option>
                        @endforeach
                    </select>
                    @php
                        $exportFilterParams = array_filter(['status' => $status, 'q' => $search, 'checkin' => $checkin]);
                    @endphp
                    <a id="previewTemplate" href="{{ route('admin.campaigns.preview', array_merge([$campaign, $templates->first()], $exportFilterParams)) }}" target="_blank" class="rounded-lg border bg-white px-3 py-1.5 text-xs font-semibold">Xem trước &amp; In</a>
                    <a id="pdfTemplate" href="{{ route('admin.campaigns.export.pdf', array_merge([$campaign, 'template_id' => $templates->first()->id], $exportFilterParams)) }}" class="rounded-lg bg-red-600 px-3 py-1.5 text-xs font-semibold text-white">PDF</a>
                    <a id="docxTemplate" href="{{ route('admin.campaigns.export.docx', array_merge([$campaign, 'template_id' => $templates->first()->id], $exportFilterParams)) }}" class="rounded-lg bg-blue-600 px-3 py-1.5 text-xs font-semibold text-white">Word</a>
                @endif
                <a href="{{ route('admin.campaigns.export.xlsx', array_filter([$campaign, 'status' => $status, 'q' => $search, 'checkin' => $checkin])) }}" class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Excel</a>
            </div>
        </details>
        <a href="{{ route('admin.campaigns.registrations',[$campaign,'trash'=>request()->boolean('trash') ? 0 : 1]) }}" class="rounded-lg border bg-white px-4 py-2 text-sm {{ request()->boolean('trash')?'border-red-300 text-red-700':'text-slate-600' }}">
            {{ request()->boolean('trash') ? 'Quay lại danh sách' : 'Thùng rác' }}
        </a>
    </div>
</div>

<form id="bulkActionForm" method="POST" action="{{ route('admin.campaigns.registrations.bulk', $campaign) }}" class="mb-4 hidden flex-wrap items-center gap-2 rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-3 text-sm shadow-sm">
    @csrf
    <span class="mr-2 font-semibold text-indigo-800">Đã chọn: <span id="selectedCount">0</span> hồ sơ</span>
    @if(request()->boolean('trash'))
        <button type="submit" name="action" value="restore" class="rounded-lg border border-emerald-300 bg-white px-3 py-1.5 font-medium text-emerald-700">Khôi phục đã chọn</button>
        @if(auth()->user()?->isSuperAdmin())
            <button type="submit" name="action" value="force_delete" onclick="return confirm('Xóa vĩnh viễn các hồ sơ đã chọn? Không thể hoàn tác!')" class="rounded-lg border border-red-300 bg-white px-3 py-1.5 font-semibold text-red-700">Xóa vĩnh viễn</button>
        @endif
    @else
        <button type="submit" name="action" value="approve" class="rounded-lg border border-emerald-300 bg-white px-3 py-1.5 font-medium text-emerald-700">Duyệt đã chọn</button>
        <input type="text" name="rejection_reason" placeholder="Lý do từ chối (tùy chọn)" class="rounded-lg border bg-white px-3 py-1.5 text-xs">
        <button type="submit" name="action" value="reject" class="rounded-lg border border-amber-300 bg-white px-3 py-1.5 font-medium text-amber-800">Từ chối đã chọn</button>
        <button type="submit" name="action" value="delete" onclick="return confirm('Chuyển các hồ sơ đã chọn vào thùng rác?')" class="rounded-lg border border-red-300 bg-white px-3 py-1.5 font-medium text-red-700">Xóa đã chọn</button>
    @endif
    <button type="button" id="clearSelectedBtn" class="ml-auto text-xs font-semibold text-slate-600 hover:underline">Bỏ chọn</button>
</form>

<div class="space-y-3 md:hidden">
@forelse($registrations as $registration)
    <article class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm">
        <div class="flex items-start justify-between gap-2">
            <div>
                <div class="text-xs font-bold text-indigo-600">{{ $registration->reg_code }}</div>
                <div class="mt-0.5 text-base font-bold text-slate-900">{{ $registration->full_name }}</div>
                <div class="text-xs text-slate-500">{{ $registration->phone }}{{ $registration->email ? ' · '.$registration->email : '' }}</div>
            </div>
            <span class="whitespace-nowrap rounded-full px-2.5 py-1 text-xs font-semibold {{ $registration->status==='approved'?'bg-emerald-50 text-emerald-700':($registration->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ $registration->statusLabel() }}</span>
        </div>
        @if($registration->status === 'rejected' && $registration->rejection_reason)
            <div class="mt-2 rounded-lg bg-red-50 px-3 py-1.5 text-xs text-red-700">Lý do: {{ $registration->rejection_reason }}</div>
        @endif
        <div class="mt-2 flex flex-wrap items-center gap-2 text-xs text-slate-500">
            <span>{{ $registration->created_at->format('d/m/Y H:i') }}</span>
            <span>·</span>
            @if($registration->isCheckedIn())
                <span class="font-semibold text-emerald-700">Đã check-in ({{ $registration->checked_in_at->format('H:i d/m') }})</span>
            @else
                <span>Chưa check-in</span>
            @endif
        </div>
        <div class="mt-3 flex flex-wrap gap-1.5 border-t pt-3 text-xs font-semibold">
            @if(request()->boolean('trash'))
                <form method="POST" action="{{ route('admin.registrations.restore',$registration->id) }}">@csrf<button class="rounded-lg border px-3 py-1.5 text-emerald-700">Khôi phục</button></form>
                @if(auth()->user()?->isSuperAdmin())
                    <form method="POST" action="{{ route('admin.registrations.force-destroy',$registration->id) }}" onsubmit="return confirm('Xóa vĩnh viễn hồ sơ này? Không thể hoàn tác!')">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 bg-red-50 px-3 py-1.5 text-red-700">Xóa vĩnh viễn</button></form>
                @endif
            @else
                <a href="{{ route('admin.registrations.show', $registration) }}" class="rounded-lg border px-3 py-1.5 text-slate-700">Chi tiết</a>
                <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-indigo-700">PDF</a>
                <form method="POST" action="{{ route('admin.registrations.status',$registration) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-1.5 text-emerald-700">Duyệt</button></form>
                <button type="button"
                    data-action="{{ route('admin.registrations.status', $registration) }}"
                    data-name="{{ $registration->full_name }} ({{ $registration->reg_code }})"
                    data-reason="{{ $registration->rejection_reason }}"
                    class="open-reject-modal rounded-lg border border-amber-200 bg-amber-50 px-3 py-1.5 text-amber-800">Từ chối</button>
                <form method="POST" action="{{ route('admin.registrations.destroy',$registration) }}" onsubmit="return confirm('Chuyển vào thùng rác?')">@csrf @method('DELETE')<button class="rounded-lg border border-red-200 px-3 py-1.5 text-red-600">Xóa</button></form>
            @endif
        </div>
    </article>
@empty
    <div class="rounded-2xl border border-dashed bg-white p-8 text-center text-sm text-slate-500">Không có dữ liệu phù hợp.</div>
@endforelse
</div>

<div class="hidden overflow-hidden rounded-2xl bg-white shadow-sm md:block">
<div class="overflow-x-auto">
<table class="w-full min-w-max text-sm">
<thead class="bg-slate-50 text-left text-slate-500">
<tr>
    <th class="p-4"><input type="checkbox" id="selectAllRows" aria-label="Chọn tất cả"></th>
    <th class="whitespace-nowrap p-4">Mã đăng ký</th>
    @foreach($campaign->formFields() as $field)
        <th class="whitespace-nowrap p-4">{{ $field['label'] }}</th>
    @endforeach
    @if($campaign->hasMemberSection())
        <th class="whitespace-nowrap p-4">{{ $campaign->isHouseholdMode() ? 'Tên hộ / nhóm' : 'Tên đội / nhóm' }}</th>
        <th class="whitespace-nowrap p-4">Thành viên</th>
    @endif
    <th class="whitespace-nowrap p-4">Trạng thái</th>
    <th class="whitespace-nowrap p-4">Check-in</th>
    <th class="whitespace-nowrap p-4">Thời gian</th>
    <th class="whitespace-nowrap p-4">Thao tác</th>
</tr>
</thead>
<tbody>
@forelse($registrations as $registration)
<tr class="border-t">
    <td class="p-4">
        <input type="checkbox" name="ids[]" value="{{ $registration->id }}" form="bulkActionForm" class="row-checkbox" aria-label="Chọn {{ $registration->reg_code }}">
    </td>
    <td class="p-4">
        <b class="whitespace-nowrap">{{ $registration->reg_code }}</b>
    </td>
    @foreach($campaign->formFields() as $field)
        @php
            $value = in_array($field['key'], ['full_name','phone','email','note'], true)
                ? $registration->{$field['key']}
                : ($registration->extra_data[$field['key']] ?? '-');
        @endphp
        <td class="max-w-xs p-4">
            @if($field['type'] === 'file' && is_string($value) && $value !== '' && $value !== '-')
                @php
                    $fileUrl = \Illuminate\Support\Facades\Storage::url($value);
                    $ext = strtolower(pathinfo($value, PATHINFO_EXTENSION));
                    $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                @endphp
                @if($isImage)
                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="inline-block">
                        <img src="{{ $fileUrl }}" alt="{{ $field['label'] }}" class="h-12 w-12 rounded-lg border object-cover">
                    </a>
                @else
                    <a href="{{ $fileUrl }}" target="_blank" rel="noopener" class="text-indigo-600 underline hover:text-indigo-800">Xem / tải tệp</a>
                @endif
            @elseif($value === null || $value === '' || $value === [])
                -
            @elseif(in_array($field['type'], ['checkbox', 'likert', 'rating', 'date'], true) || is_array($value))
                {{ $registration->formatFieldValue($field, $value) ?: '-' }}
            @else
                {{ $value }}
            @endif
        </td>
    @endforeach
    @if($campaign->hasMemberSection())
        <td class="whitespace-nowrap p-4">{{ $registration->extra_data['household_name'] ?? $registration->extra_data['team_name'] ?? '-' }}</td>
        <td class="p-4">
            @forelse($registration->extra_data['household_members'] ?? [] as $index => $member)
                <div class="mb-2 min-w-52 rounded-lg border bg-slate-50 px-3 py-2">
                    <b>Thành viên {{ $index + 1 }}</b>
                    @foreach($campaign->memberFields() as $field)
                        <div class="text-xs text-slate-600">
                            {{ $field['label'] }}: {{ $registration->formatFieldValue($field, $member[$field['key']] ?? null) ?: '-' }}
                        </div>
                    @endforeach
                </div>
            @empty
                -
            @endforelse
        </td>
    @endif
    <td class="p-4">
        <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs {{ $registration->status==='approved'?'bg-emerald-50 text-emerald-700':($registration->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ $registration->statusLabel() }}</span>
        @if($registration->status === 'rejected' && $registration->rejection_reason)
            <div class="mt-1 max-w-44 text-xs text-red-600">{{ $registration->rejection_reason }}</div>
        @endif
    </td>
    <td class="p-4 whitespace-nowrap text-xs">
        @if($registration->isCheckedIn())
            <span class="rounded-full bg-emerald-50 px-2.5 py-1 font-semibold text-emerald-700">{{ $registration->checked_in_at->format('H:i d/m') }}</span>
        @else
            <span class="text-slate-400">Chưa</span>
        @endif
    </td>
    <td class="p-4 whitespace-nowrap">{{ $registration->created_at->format('d/m/Y H:i') }}</td>
    <td class="p-4">
        <div class="flex flex-wrap gap-1.5">
            @if(request()->boolean('trash'))
                <form method="POST" action="{{ route('admin.registrations.restore',$registration->id) }}">@csrf<button class="rounded border px-2 py-1 text-emerald-700">Khôi phục</button></form>
                @if(auth()->user()?->isSuperAdmin())
                    <form method="POST" action="{{ route('admin.registrations.force-destroy',$registration->id) }}" onsubmit="return confirm('Xóa vĩnh viễn hồ sơ này? Không thể hoàn tác!')">@csrf @method('DELETE')<button class="rounded border border-red-200 bg-red-50 px-2 py-1 text-red-700">Xóa vĩnh viễn</button></form>
                @endif
            @else
                <a href="{{ route('admin.registrations.show', $registration) }}" class="rounded border px-2 py-1 text-slate-700">Chi tiết</a>
                <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="rounded border border-indigo-200 px-2 py-1 text-indigo-700" title="Tải phiếu PDF cá nhân">PDF</a>
                <form method="POST" action="{{ route('admin.registrations.status',$registration) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="rounded border px-2 py-1 text-emerald-700">Duyệt</button></form>
                <button type="button"
                    data-action="{{ route('admin.registrations.status', $registration) }}"
                    data-name="{{ $registration->full_name }} ({{ $registration->reg_code }})"
                    data-reason="{{ $registration->rejection_reason }}"
                    class="open-reject-modal rounded border px-2 py-1 text-amber-700">Từ chối</button>
                <form method="POST" action="{{ route('admin.registrations.destroy',$registration) }}" onsubmit="return confirm('Chuyển vào thùng rác?')">@csrf @method('DELETE')<button class="rounded border px-2 py-1 text-red-600">Xóa</button></form>
            @endif
        </div>
    </td>
</tr>
@empty
<tr><td colspan="{{ count($campaign->formFields()) + 6 + ($campaign->hasMemberSection() ? 2 : 0) }}" class="p-10 text-center text-slate-500">Không có dữ liệu phù hợp.</td></tr>
@endforelse
</tbody></table></div></div>
<div class="mt-5">{{ $registrations->links() }}</div>

<dialog id="rejectReasonDialog" class="w-full max-w-md rounded-2xl p-0">
    <form id="rejectReasonForm" method="POST" action="" class="p-6">
        @csrf @method('PATCH')
        <input type="hidden" name="status" value="rejected">
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold">Từ chối hồ sơ</h2>
            <button type="button" onclick="this.closest('dialog').close()">✕</button>
        </div>
        <p id="rejectTargetName" class="mt-2 text-sm text-slate-600"></p>
        <div class="mt-4">
            <label class="mb-1 block text-sm font-semibold">Lý do từ chối (tùy chọn)</label>
            <textarea id="rejectReasonInput" name="rejection_reason" rows="3" maxlength="500" placeholder="Ví dụ: Thiếu thông tin liên hệ, không đúng đối tượng..." class="w-full rounded-lg border px-3 py-2 text-sm"></textarea>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg border px-4 py-2 text-sm">Hủy</button>
            <button class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white">Xác nhận từ chối</button>
        </div>
    </form>
</dialog>

@if(!request()->boolean('trash'))
<dialog id="manualRegistrationDialog" class="w-full max-w-xl rounded-2xl p-0">
    <form method="POST" action="{{ route('admin.campaigns.registrations.store', $campaign) }}" class="p-6">
        @csrf
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold">Thêm đăng ký thủ công</h2>
            <button type="button" onclick="this.closest('dialog').close()">✕</button>
        </div>
        <div class="mt-4 grid gap-3 md:grid-cols-2">
            <div>
                <label class="mb-1 block text-xs font-semibold">Họ và tên *</label>
                <input name="full_name" required class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Số điện thoại *</label>
                <input name="phone" required class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Email</label>
                <input type="email" name="email" class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Trạng thái</label>
                <select name="status" class="w-full rounded-lg border px-3 py-2 text-sm">
                    <option value="approved">Đã xác nhận</option>
                    <option value="pending">Chờ duyệt</option>
                    <option value="rejected">Từ chối</option>
                </select>
            </div>
            @if($campaign->hasMemberSection())
                <div class="md:col-span-2">
                    <label class="mb-1 block text-xs font-semibold">{{ $campaign->isHouseholdMode() ? 'Tên hộ / nhóm' : 'Tên đội / nhóm' }}</label>
                    <input name="household_name" class="w-full rounded-lg border px-3 py-2 text-sm">
                </div>
            @endif
            @foreach($campaign->formFields() as $field)
                @if(!in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true) && $field['type'] !== 'file' && $field['type'] !== 'likert')
                    <div class="{{ $field['type'] === 'textarea' ? 'md:col-span-2' : '' }}">
                        <label class="mb-1 block text-xs font-semibold">{{ $field['label'] }}</label>
                        @if($field['type'] === 'textarea')
                            <textarea name="extra[{{ $field['key'] }}]" rows="2" class="w-full rounded-lg border px-3 py-2 text-sm"></textarea>
                        @elseif(in_array($field['type'], ['select', 'radio'], true))
                            <select name="extra[{{ $field['key'] }}]" class="w-full rounded-lg border px-3 py-2 text-sm">
                                <option value="">-- Chọn --</option>
                                @foreach($field['options'] as $option)
                                    <option value="{{ $option }}">{{ $option }}</option>
                                @endforeach
                            </select>
                        @elseif($field['type'] === 'date')
                            @include('partials.vn-date-input', [
                                'name' => 'extra['.$field['key'].']',
                                'value' => old('extra.'.$field['key']),
                                'required' => false,
                                'inputClass' => 'w-full rounded-lg border px-3 py-2 text-sm',
                            ])
                        @else
                            <input type="{{ in_array($field['type'], ['time', 'number', 'email', 'tel'], true) ? $field['type'] : 'text' }}" name="extra[{{ $field['key'] }}]" class="w-full rounded-lg border px-3 py-2 text-sm">
                        @endif
                    </div>
                @endif
            @endforeach
            <div class="md:col-span-2">
                <label class="mb-1 block text-xs font-semibold">Ghi chú</label>
                <textarea name="note" rows="2" class="w-full rounded-lg border px-3 py-2 text-sm"></textarea>
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg border px-4 py-2 text-sm">Hủy</button>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Lưu đăng ký</button>
        </div>
    </form>
</dialog>
<dialog id="importRegistrationsDialog" class="w-full max-w-md rounded-2xl p-0">
    <form method="POST" action="{{ route('admin.campaigns.registrations.import', $campaign) }}" enctype="multipart/form-data" class="p-6">
        @csrf
        <div class="flex items-center justify-between">
            <h2 class="text-lg font-bold">Nhập danh sách từ Excel / CSV</h2>
            <button type="button" onclick="this.closest('dialog').close()">✕</button>
        </div>
        <p class="mt-2 text-xs text-slate-500">Tải file mẫu để xem đúng tên cột. Các dòng thiếu Họ tên/SĐT hoặc trùng SĐT sẽ tự động được bỏ qua.</p>
        <div class="mt-3">
            <a href="{{ route('admin.campaigns.registrations.import-template', $campaign) }}" class="inline-block rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">↓ Tải file Excel mẫu</a>
        </div>
        <div class="mt-4 space-y-3">
            <div>
                <label class="mb-1 block text-xs font-semibold">Chọn tệp (.xlsx, .xls, .csv) *</label>
                <input type="file" name="file" accept=".xlsx,.xls,.csv" required class="w-full rounded-lg border px-3 py-2 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Trạng thái mặc định sau khi nhập</label>
                <select name="default_status" class="w-full rounded-lg border px-3 py-2 text-sm">
                    <option value="approved">Đã xác nhận</option>
                    <option value="pending">Chờ duyệt</option>
                </select>
            </div>
        </div>
        <div class="mt-5 flex justify-end gap-2">
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg border px-4 py-2 text-sm">Hủy</button>
            <button class="rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white">Bắt đầu nhập</button>
        </div>
    </form>
</dialog>
@endif

@pushOnce('scripts')
@php
    $filterSuffixParams = array_filter(['status' => $status, 'q' => $search, 'checkin' => $checkin]);
    $templateUrls = [
        'preview' => $templates->mapWithKeys(fn ($template) => [$template->id => route('admin.campaigns.preview', array_merge([$campaign, $template], $filterSuffixParams))])->all(),
        'pdf' => $templates->mapWithKeys(fn ($template) => [$template->id => route('admin.campaigns.export.pdf', array_merge([$campaign, 'template_id' => $template->id], $filterSuffixParams))])->all(),
        'docx' => $templates->mapWithKeys(fn ($template) => [$template->id => route('admin.campaigns.export.docx', array_merge([$campaign, 'template_id' => $template->id], $filterSuffixParams))])->all(),
    ];
@endphp
<script>
document.addEventListener('DOMContentLoaded', () => {
    const select = document.getElementById('templateSelector');
    if (select) {
        const urls = @json($templateUrls);
        const update = () => {
            const id = String(select.value);
            document.getElementById('previewTemplate').href = urls.preview[id];
            document.getElementById('pdfTemplate').href = urls.pdf[id];
            document.getElementById('docxTemplate').href = urls.docx[id];
        };
        select.addEventListener('change', update);
    }

    const selectAll = document.getElementById('selectAllRows');
    const rowChecks = () => [...document.querySelectorAll('.row-checkbox')];
    const countEl = document.getElementById('selectedCount');
    const bulkForm = document.getElementById('bulkActionForm');
    const clearSelectedBtn = document.getElementById('clearSelectedBtn');
    const syncCount = () => {
        const checks = rowChecks();
        const checked = checks.filter((el) => el.checked).length;
        if (countEl) countEl.textContent = String(checked);
        if (bulkForm) {
            bulkForm.classList.toggle('hidden', checked === 0);
            bulkForm.classList.toggle('flex', checked > 0);
        }
        if (selectAll) {
            selectAll.checked = checks.length > 0 && checked === checks.length;
        }
    };
    selectAll?.addEventListener('change', () => {
        rowChecks().forEach((el) => { el.checked = selectAll.checked; });
        syncCount();
    });
    rowChecks().forEach((el) => el.addEventListener('change', syncCount));
    clearSelectedBtn?.addEventListener('click', () => {
        rowChecks().forEach((el) => { el.checked = false; });
        if (selectAll) selectAll.checked = false;
        syncCount();
    });

    const copyBtn = document.getElementById('copyCampaignLinkBtn');
    copyBtn?.addEventListener('click', async () => {
        const url = copyBtn.dataset.url || '';
        try {
            await navigator.clipboard.writeText(url);
        } catch {
            const temp = document.createElement('input');
            temp.value = url;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            temp.remove();
        }
        const original = copyBtn.textContent;
        copyBtn.textContent = 'Đã chép link!';
        setTimeout(() => { copyBtn.textContent = original; }, 1500);
    });

    bulkForm?.addEventListener('submit', (event) => {
        const checked = rowChecks().filter((el) => el.checked).length;
        if (checked === 0) {
            event.preventDefault();
            alert('Vui lòng chọn ít nhất một hồ sơ.');
        }
    });

    const rejectDialog = document.getElementById('rejectReasonDialog');
    const rejectForm = document.getElementById('rejectReasonForm');
    const rejectName = document.getElementById('rejectTargetName');
    const rejectInput = document.getElementById('rejectReasonInput');
    document.querySelectorAll('.open-reject-modal').forEach((button) => {
        button.addEventListener('click', () => {
            rejectForm.action = button.dataset.action || '';
            rejectName.textContent = button.dataset.name || '';
            rejectInput.value = button.dataset.reason || '';
            rejectDialog.showModal();
        });
    });
});
</script>
@endPushOnce
@endsection
