@extends('layouts.admin')
@section('title', 'Chi tiết hồ sơ - '.$registration->reg_code)
@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="text-sm text-indigo-600">← Danh sách {{ $campaign->title }}</a>
        <h1 class="mt-2 text-3xl font-bold">{{ $registration->full_name }}</h1>
        <p class="mt-1 text-sm text-slate-500">Mã đăng ký: <b>{{ $registration->reg_code }}</b> · Tạo lúc {{ $registration->created_at?->format('d/m/Y H:i') }}</p>
    </div>
    <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="rounded-xl bg-indigo-600 px-4 py-2.5 text-sm font-semibold text-white">Tải phiếu PDF</a>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
    <div class="space-y-5 lg:col-span-1">
        <div class="rounded-2xl bg-white p-6 text-center shadow-sm">
            <span class="inline-block rounded-full px-3 py-1 text-xs font-bold {{ $registration->status==='approved'?'bg-emerald-50 text-emerald-700':($registration->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ $registration->statusLabel() }}</span>
            @if($registration->status === 'rejected' && $registration->rejection_reason)
                <div class="mt-3 rounded-lg border border-red-200 bg-red-50 p-3 text-left text-xs text-red-700">
                    <b>Lý do từ chối:</b> {{ $registration->rejection_reason }}
                </div>
            @endif
            <div class="mx-auto mt-5 w-fit rounded-xl border bg-white p-3">{!! $qrSvg !!}</div>
            <p class="mt-3 text-xs text-slate-500">Mã QR tra cứu công khai</p>
            <div class="mt-4 border-t pt-4">
                @if($registration->isCheckedIn())
                    <div class="text-xs font-semibold text-emerald-700">Đã check-in lúc {{ $registration->checked_in_at->format('H:i d/m/Y') }}</div>
                    <form method="POST" action="{{ route('admin.registrations.checkin.destroy', $registration) }}" class="mt-2" onsubmit="return confirm('Hủy trạng thái check-in?')">
                        @csrf @method('DELETE')
                        <button class="rounded-lg border border-red-200 px-3 py-1.5 text-xs text-red-600">Hủy check-in</button>
                    </form>
                @else
                    <div class="text-xs text-slate-500">Chưa check-in</div>
                    @if($registration->status !== 'rejected')
                        <form method="POST" action="{{ route('admin.campaigns.checkin.store', $campaign) }}" class="mt-2">
                            @csrf
                            <input type="hidden" name="code" value="{{ $registration->reg_code }}">
                            <input type="hidden" name="allow_pending" value="1">
                            <button class="rounded-lg bg-emerald-600 px-3 py-1.5 text-xs font-semibold text-white">Check-in ngay</button>
                        </form>
                    @endif
                @endif
            </div>
        </div>

        <div class="rounded-2xl bg-white p-6 shadow-sm">
            <h2 class="mb-3 text-base font-bold">Tệp đính kèm & thành viên</h2>
            @php $hasAttachments = false; @endphp
            @foreach($campaign->formFields() as $field)
                @if($field['type'] === 'file' && !empty($registration->extra_data[$field['key']]))
                    @php
                        $hasAttachments = true;
                        $path = (string) $registration->extra_data[$field['key']];
                        $url = \Illuminate\Support\Facades\Storage::url($path);
                        $isImage = in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                    @endphp
                    <div class="mb-3">
                        <div class="mb-1 text-xs font-semibold text-slate-500">{{ $field['label'] }}</div>
                        @if($isImage)
                            <a href="{{ $url }}" target="_blank" rel="noopener"><img src="{{ $url }}" alt="{{ $field['label'] }}" class="max-h-48 rounded-lg border object-cover"></a>
                        @else
                            <a href="{{ $url }}" target="_blank" rel="noopener" class="text-sm text-indigo-600 underline">Xem / tải tệp</a>
                        @endif
                    </div>
                @endif
            @endforeach
            @php $memberLines = $registration->formatHouseholdMembers($campaign); @endphp
            @if($memberLines !== [])
                <div class="mt-2">
                    <div class="mb-2 text-xs font-semibold text-slate-500">Danh sách thành viên</div>
                    <ul class="space-y-1.5 text-sm">
                        @foreach($memberLines as $line)
                            <li class="rounded-lg bg-slate-50 px-3 py-2">{{ $line }}</li>
                        @endforeach
                    </ul>
                </div>
            @elseif(!$hasAttachments)
                <p class="text-sm text-slate-500">Không có tệp đính kèm hoặc thành viên.</p>
            @endif
        </div>
    </div>

    <div class="lg:col-span-2">
        <form method="POST" action="{{ route('admin.registrations.update', $registration) }}" class="rounded-2xl bg-white p-6 shadow-sm">
            @csrf @method('PATCH')
            <h2 class="text-lg font-bold">Cập nhật thông tin hồ sơ</h2>
            <div class="mt-5 grid gap-4 md:grid-cols-2">
                <div>
                    <label class="mb-1 block text-sm font-semibold">Họ và tên *</label>
                    <input name="full_name" value="{{ old('full_name', $registration->full_name) }}" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Số điện thoại *</label>
                    <input name="phone" value="{{ old('phone', $registration->phone) }}" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Email</label>
                    <input type="email" name="email" value="{{ old('email', $registration->email) }}" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-sm font-semibold">Trạng thái *</label>
                    <select name="status" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                        <option value="pending" @selected(old('status', $registration->status) === 'pending')>Chờ duyệt</option>
                        <option value="approved" @selected(old('status', $registration->status) === 'approved')>Đã xác nhận</option>
                        <option value="rejected" @selected(old('status', $registration->status) === 'rejected')>Từ chối</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-semibold">Lý do từ chối (nếu từ chối)</label>
                    <textarea name="rejection_reason" rows="2" class="w-full rounded-lg border px-3 py-2.5 text-sm">{{ old('rejection_reason', $registration->rejection_reason) }}</textarea>
                </div>
                @if($campaign->hasMemberSection())
                    <div class="md:col-span-2">
                        <label class="mb-1 block text-sm font-semibold">{{ $campaign->isHouseholdMode() ? 'Tên hộ / nhóm' : 'Tên đội / nhóm' }}</label>
                        <input name="household_name" value="{{ old('household_name', $registration->extra_data['household_name'] ?? $registration->extra_data['team_name'] ?? '') }}" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                    </div>
                @endif
                @foreach($campaign->formFields() as $field)
                    @if(!in_array($field['key'], ['full_name', 'phone', 'email', 'note'], true) && $field['type'] !== 'file' && $field['type'] !== 'likert')
                        @php
                            $raw = $registration->extra_data[$field['key']] ?? '';
                            $inputVal = is_array($raw) ? implode(', ', $raw) : $raw;
                        @endphp
                        <div class="{{ $field['type'] === 'textarea' ? 'md:col-span-2' : '' }}">
                            <label class="mb-1 block text-sm font-semibold">{{ $field['label'] }}</label>
                            @if($field['type'] === 'textarea')
                                <textarea name="extra[{{ $field['key'] }}]" rows="2" class="w-full rounded-lg border px-3 py-2.5 text-sm">{{ old('extra.'.$field['key'], $inputVal) }}</textarea>
                            @elseif(in_array($field['type'], ['select', 'radio'], true))
                                <select name="extra[{{ $field['key'] }}]" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                                    <option value="">-- Chọn --</option>
                                    @foreach($field['options'] as $option)
                                        <option value="{{ $option }}" @selected(old('extra.'.$field['key'], $inputVal) === $option)>{{ $option }}</option>
                                    @endforeach
                                </select>
                            @elseif($field['type'] === 'date')
                                @include('partials.vn-date-input', [
                                    'name' => 'extra['.$field['key'].']',
                                    'value' => old('extra.'.$field['key'], $inputVal),
                                    'required' => false,
                                    'inputClass' => 'w-full rounded-lg border px-3 py-2.5 text-sm',
                                ])
                            @else
                                <input type="{{ in_array($field['type'], ['time', 'number', 'email', 'tel'], true) ? $field['type'] : 'text' }}" name="extra[{{ $field['key'] }}]" value="{{ old('extra.'.$field['key'], $inputVal) }}" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                            @endif
                        </div>
                    @endif
                @endforeach
                <div class="md:col-span-2">
                    <label class="mb-1 block text-sm font-semibold">Ghi chú</label>
                    <textarea name="note" rows="3" class="w-full rounded-lg border px-3 py-2.5 text-sm">{{ old('note', $registration->note) }}</textarea>
                </div>
                @if($campaign->hasMemberSection())
                    @php
                        $editMembers = old('members', $registration->extra_data['household_members'] ?? []);
                        if (! is_array($editMembers) || $editMembers === []) {
                            $editMembers = [[]];
                        } else {
                            $editMembers = array_values($editMembers);
                        }
                    @endphp
                    <div class="md:col-span-2 rounded-xl border border-slate-200 p-4">
                        <div class="mb-3 flex items-center justify-between">
                            <h3 class="text-sm font-bold text-slate-800">{{ $campaign->isHouseholdMode() ? 'Danh sách thành viên trong hộ' : 'Danh sách thành viên đội' }}</h3>
                            <button type="button" id="adminAddMemberBtn" class="rounded-lg border border-indigo-200 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">+ Thêm thành viên</button>
                        </div>
                        <div id="adminMemberRows" class="space-y-3">
                            @foreach($editMembers as $memberIndex => $memberValues)
                                <div class="admin-member-row rounded-lg border bg-slate-50 p-3">
                                    <div class="mb-2 flex items-center justify-between text-xs">
                                        <b class="text-slate-700">Thành viên {{ $memberIndex + 1 }}</b>
                                        <button type="button" class="admin-remove-member text-red-600 {{ count($editMembers) === 1 ? 'hidden' : '' }}">Xóa</button>
                                    </div>
                                    <div class="grid gap-3 md:grid-cols-2">
                                        @foreach($campaign->memberFields() as $memberField)
                                            @php
                                                $mKey = $memberField['key'];
                                                $mVal = is_array($memberValues) ? ($memberValues[$mKey] ?? '') : '';
                                            @endphp
                                            <div>
                                                <label class="mb-1 block text-xs font-semibold text-slate-600">{{ $memberField['label'] }}</label>
                                                @if($memberField['type'] === 'textarea')
                                                    <textarea name="members[{{ $memberIndex }}][{{ $mKey }}]" rows="2" class="w-full rounded-lg border bg-white px-3 py-2 text-sm">{{ $mVal }}</textarea>
                                                @elseif(in_array($memberField['type'], ['select', 'radio'], true))
                                                    <select name="members[{{ $memberIndex }}][{{ $mKey }}]" class="w-full rounded-lg border bg-white px-3 py-2 text-sm">
                                                        <option value="">-- Chọn --</option>
                                                        @foreach($memberField['options'] as $option)
                                                            <option value="{{ $option }}" @selected($mVal === $option)>{{ $option }}</option>
                                                        @endforeach
                                                    </select>
                                                @elseif($memberField['type'] === 'date')
                                                    @include('partials.vn-date-input', [
                                                        'name' => 'members['.$memberIndex.']['.$mKey.']',
                                                        'value' => $mVal,
                                                        'required' => false,
                                                        'inputClass' => 'w-full rounded-lg border bg-white px-3 py-2 text-sm',
                                                    ])
                                                @else
                                                    <input type="{{ $memberField['type'] === 'tel' ? 'tel' : $memberField['type'] }}" name="members[{{ $memberIndex }}][{{ $mKey }}]" value="{{ $mVal }}" class="w-full rounded-lg border bg-white px-3 py-2 text-sm">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                    @pushOnce('scripts')
                    <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const rows = document.getElementById('adminMemberRows');
                        const addBtn = document.getElementById('adminAddMemberBtn');
                        if (!rows || !addBtn) return;
                        const renumber = () => {
                            [...rows.querySelectorAll('.admin-member-row')].forEach((row, index) => {
                                row.querySelector('b').textContent = `Thành viên ${index + 1}`;
                                row.querySelectorAll('[name]').forEach((input) => {
                                    input.name = input.name.replace(/members\[\d+\]/, `members[${index}]`);
                                });
                                row.querySelector('.admin-remove-member')?.classList.toggle('hidden', rows.children.length === 1);
                            });
                        };
                        addBtn.addEventListener('click', () => {
                            const row = rows.firstElementChild.cloneNode(true);
                            row.querySelectorAll('input,textarea,select').forEach((input) => {
                                if (input.tagName === 'SELECT') input.selectedIndex = 0;
                                else input.value = '';
                            });
                            rows.appendChild(row);
                            renumber();
                        });
                        rows.addEventListener('click', (event) => {
                            if (event.target.classList.contains('admin-remove-member')) {
                                event.target.closest('.admin-member-row').remove();
                                renumber();
                            }
                        });
                    });
                    </script>
                    @endPushOnce
                @endif
            </div>
            <div class="mt-6 flex justify-end gap-2">
                <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="rounded-xl border px-5 py-2.5 text-sm font-semibold">Quay lại</a>
                <button class="rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white">Lưu thay đổi</button>
            </div>
        </form>
    </div>
</div>
@endsection
