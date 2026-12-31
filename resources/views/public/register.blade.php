@extends('layouts.app')
@section('title', 'Đăng ký - '.$campaign->title)
@section('content')
<section class="mx-auto max-w-2xl px-3 py-5 sm:px-5 sm:py-10">
    <div class="glass overflow-hidden rounded-2xl sm:rounded-3xl">
        <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-violet-600 to-sky-500"></div>
        <div class="p-4 sm:p-9">
        <a href="{{ route('public.home') }}" class="inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 transition-colors hover:bg-indigo-100">← Quay lại danh sách</a>
        <p class="mt-4 text-xs font-semibold uppercase tracking-wider text-indigo-600 sm:text-sm">Phiếu đăng ký</p>
        <h1 class="mt-1 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">{{ $campaign->title }}</h1>
        @if($campaign->description)<p class="mt-3 text-slate-600">{{ $campaign->description }}</p>@endif
        @php
            $remainingSlots = $campaign->max_slots !== null ? max(0, $campaign->max_slots - $campaign->activeRegistrationsCount()) : null;
        @endphp
        <div class="mt-4 flex flex-wrap gap-2 text-xs">
            <span class="rounded-full bg-slate-100 px-3 py-1 text-slate-600">Hạn: <b>{{ $campaign->end_at?->format('d/m/Y H:i') ?? 'Không giới hạn' }}</b></span>
            <span class="rounded-full bg-emerald-50 px-3 py-1 text-emerald-700">{{ $remainingSlots === null ? 'Không giới hạn chỗ' : 'Còn '.$remainingSlots.' chỗ' }}</span>
        </div>
        <p class="mt-4 text-xs text-slate-500">Các mục có dấu <span class="font-bold text-red-500">*</span> là bắt buộc.</p>
        @if($errors->any())
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('public.register.store', $campaign->slug) }}" enctype="multipart/form-data" class="mt-7 space-y-5">
            @csrf
            <div class="hidden" aria-hidden="true">
                <label>Website</label>
                <input type="text" name="website_url" value="" tabindex="-1" autocomplete="off">
            </div>
            @foreach($campaign->formFields() as $field)
                @php
                    $key = $field['key'];
                    $required = (bool) ($field['required'] ?? false);
                @endphp
                <div>
                    <label class="mb-2 block text-sm font-semibold">{{ $field['label'] }}{{ $required ? ' *' : '' }}</label>
                    @if($field['type'] === 'textarea')
                        <textarea name="{{ $key }}" rows="3" @if($required) required @endif class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500">{{ old($key) }}</textarea>
                    @elseif($field['type'] === 'select')
                        <select name="{{ $key }}" @if($required) required @endif class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500">
                            <option value="">-- Chọn --</option>
                            @foreach($field['options'] as $option)
                                <option value="{{ $option }}" @selected(old($key) === $option)>{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif($field['type'] === 'radio')
                        <div class="flex flex-wrap gap-4">
                            @foreach($field['options'] as $option)
                                <label class="flex items-center gap-2"><input type="radio" name="{{ $key }}" value="{{ $option }}" @checked(old($key) === $option) @if($required) required @endif>{{ $option }}</label>
                            @endforeach
                        </div>
                    @elseif($field['type'] === 'checkbox')
                        @if($field['options'])
                            <div class="flex flex-wrap gap-3">
                                @foreach($field['options'] as $option)
                                    <label class="flex items-center gap-2 rounded-lg border px-3 py-2">
                                        <input type="checkbox" name="{{ $key }}[]" value="{{ $option }}" @checked(in_array($option, old($key, [])))>
                                        {{ $option }}
                                    </label>
                                @endforeach
                            </div>
                        @else
                            <label class="flex items-center gap-2"><input type="hidden" name="{{ $key }}" value="0"><input type="checkbox" name="{{ $key }}" value="1" @checked(old($key) == '1') @if($required) required @endif>{{ $field['label'] }}</label>
                        @endif
                    @elseif($field['type'] === 'rating')
                        <div class="flex flex-wrap gap-2">
                            @for($rating = 1; $rating <= 5; $rating++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="{{ $key }}" value="{{ $rating }}" class="peer sr-only" @checked((string) old($key) === (string) $rating) @if($required) required @endif>
                                    <span class="grid h-11 w-11 place-items-center rounded-xl border border-slate-300 bg-white text-sm font-bold text-slate-700 transition hover:border-amber-400 peer-checked:border-amber-500 peer-checked:bg-amber-400 peer-checked:text-white">{{ $rating }} ★</span>
                                </label>
                            @endfor
                        </div>
                    @elseif($field['type'] === 'likert')
                        <p class="mb-1.5 text-xs text-slate-500 sm:hidden">← Vuốt ngang bảng để chọn đủ các mức →</p>
                        <div class="overflow-x-auto rounded-xl border">
                            <table class="w-full min-w-[460px] text-xs sm:text-sm">
                                <thead class="bg-slate-50"><tr><th class="p-2.5 text-left sm:p-3">Tiêu chí</th><th class="p-2 text-center sm:p-3">Rất không hài lòng</th><th class="p-2 text-center sm:p-3">Không hài lòng</th><th class="p-2 text-center sm:p-3">Bình thường</th><th class="p-2 text-center sm:p-3">Hài lòng</th><th class="p-2 text-center sm:p-3">Rất hài lòng</th></tr></thead>
                                <tbody>
                                    @foreach($field['options'] as $optionIndex => $option)
                                        <tr class="border-t"><td class="p-2.5 font-medium sm:p-3">{{ $option }}</td>
                                            @for($likert = 1; $likert <= 5; $likert++)
                                                <td class="p-2 text-center sm:p-3"><input type="radio" class="h-4 w-4" name="{{ $key }}[{{ $optionIndex }}]" value="{{ $likert }}" @checked((string) old($key.'.'.$optionIndex) === (string) $likert) @if($required) required @endif></td>
                                            @endfor
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @elseif($field['type'] === 'file')
                        <input type="file" name="{{ $key }}" accept=".jpg,.jpeg,.png,.pdf,.doc,.docx" @if($required) required @endif class="w-full rounded-xl border border-slate-300 px-4 py-3 text-sm">
                        <p class="mt-1 text-xs text-slate-500">Hỗ trợ JPG, PNG, PDF, Word (tối đa 5MB).</p>
                    @elseif($field['type'] === 'date')
                        @include('partials.vn-date-input', [
                            'name' => $key,
                            'value' => old($key),
                            'required' => $required,
                            'inputClass' => 'w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500',
                        ])
                    @else
                        <input
                            type="{{ $field['type'] === 'tel' ? 'tel' : $field['type'] }}"
                            name="{{ $key }}"
                            value="{{ old($key) }}"
                            @if($required) required @endif
                            class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500"
                        >
                    @endif
                </div>
            @endforeach
            @if($campaign->hasMemberSection())
                @php
                    $isHousehold = $campaign->isHouseholdMode();
                    $oldMembers = old('members');
                    if (! is_array($oldMembers) || $oldMembers === []) {
                        $oldMembers = [[]];
                    } else {
                        $oldMembers = array_values($oldMembers);
                    }
                    $showTeamInitially = $isHousehold || old('registration_type') === 'Đồng đội';
                @endphp
                <div id="memberSection" class="space-y-5 {{ $showTeamInitially ? '' : 'hidden' }}" data-mode="{{ $isHousehold ? 'household' : 'team' }}">
                    @if($isHousehold)
                        <div class="rounded-2xl border border-indigo-100 bg-indigo-50/40 p-5">
                            <label class="mb-2 block text-sm font-semibold">Tên hộ gia đình / nhóm đại diện *</label>
                            <input name="household_name" value="{{ old('household_name') }}" required class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3">
                        </div>
                    @endif
                    <div>
                        <div class="mb-3 flex items-center justify-between">
                            <h2 class="text-lg font-bold">{{ $isHousehold ? 'Thành viên trong hộ' : 'Thành viên đội / nhóm' }}</h2>
                            <button type="button" id="addMember" class="rounded-lg border border-indigo-300 px-3 py-2 text-sm font-semibold text-indigo-700">+ Thêm thành viên</button>
                        </div>
                        <div id="memberRows" class="space-y-4">
                            @foreach($oldMembers as $memberIndex => $memberValues)
                                <div class="member-row rounded-2xl border p-4">
                                    <div class="mb-3 flex items-center justify-between"><b>Thành viên {{ $memberIndex + 1 }}</b><button type="button" class="remove-member {{ count($oldMembers) === 1 ? 'hidden' : '' }} text-sm text-red-600">Xóa</button></div>
                                    <div class="grid gap-3 md:grid-cols-2">
                                        @foreach($campaign->memberFields() as $field)
                                            @php
                                                $memberKey = $field['key'];
                                                $oldMemberValue = is_array($memberValues) ? ($memberValues[$memberKey] ?? '') : '';
                                            @endphp
                                            <div>
                                                <label class="mb-1 block text-sm font-semibold">{{ $field['label'] }}{{ $field['required'] ? ' *' : '' }}</label>
                                                @if($field['type'] === 'textarea')
                                                    <textarea name="members[{{ $memberIndex }}][{{ $memberKey }}]" rows="2" @if($field['required']) required @endif class="w-full rounded-lg border px-3 py-2">{{ $oldMemberValue }}</textarea>
                                                @elseif(in_array($field['type'], ['select','radio'], true))
                                                    <select name="members[{{ $memberIndex }}][{{ $memberKey }}]" @if($field['required']) required @endif class="w-full rounded-lg border px-3 py-2">
                                                        <option value="">-- Chọn --</option>
                                                        @foreach($field['options'] as $option)<option value="{{ $option }}" @selected($oldMemberValue === $option)>{{ $option }}</option>@endforeach
                                                    </select>
                                                @elseif($field['type'] === 'date')
                                                    @include('partials.vn-date-input', [
                                                        'name' => 'members['.$memberIndex.']['.$memberKey.']',
                                                        'value' => $oldMemberValue,
                                                        'required' => $field['required'],
                                                        'inputClass' => 'w-full rounded-lg border px-3 py-2',
                                                    ])
                                                @else
                                                    <input type="{{ $field['type'] === 'tel' ? 'tel' : $field['type'] }}" name="members[{{ $memberIndex }}][{{ $memberKey }}]" value="{{ $oldMemberValue }}" @if($field['required']) required @endif class="w-full rounded-lg border px-3 py-2">
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
                @pushOnce('scripts')
                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const section = document.getElementById('memberSection');
                        const rows = document.getElementById('memberRows');
                        const add = document.getElementById('addMember');
                        if (!section || !rows || !add) return;
                        const form = section.closest('form');
                        const isTeamMode = section.dataset.mode === 'team';
                        const setSectionEnabled = (enabled) => {
                            section.classList.toggle('hidden', !enabled);
                            section.querySelectorAll('input,textarea,select').forEach((input) => {
                                input.disabled = !enabled;
                            });
                            if (isTeamMode && form && form.elements.team_name) {
                                form.elements.team_name.required = enabled;
                            }
                        };
                        const syncTeamVisibility = () => {
                            if (!isTeamMode || !form) {
                                setSectionEnabled(true);
                                return;
                            }
                            const checked = form.querySelector('input[name="registration_type"]:checked');
                            const selectType = form.querySelector('select[name="registration_type"]');
                            const typeValue = checked ? checked.value : (selectType ? selectType.value : '');
                            setSectionEnabled(typeValue === 'Đồng đội');
                        };
                        const renumber = () => {
                            [...rows.querySelectorAll('.member-row')].forEach((row, index) => {
                                row.querySelector('b').textContent = `Thành viên ${index + 1}`;
                                row.querySelectorAll('[name]').forEach((input) => {
                                    input.name = input.name.replace(/members\[\d+\]/, `members[${index}]`);
                                });
                                const remove = row.querySelector('.remove-member');
                                remove.classList.toggle('hidden', rows.children.length === 1);
                            });
                        };
                        add.addEventListener('click', () => {
                            const row = rows.firstElementChild.cloneNode(true);
                            row.querySelectorAll('input,textarea,select').forEach((input) => {
                                if (input.tagName === 'SELECT') input.selectedIndex = 0;
                                else input.value = '';
                                input.disabled = false;
                            });
                            rows.appendChild(row);
                            renumber();
                        });
                        rows.addEventListener('click', (event) => {
                            if (event.target.classList.contains('remove-member')) {
                                event.target.closest('.member-row').remove();
                                renumber();
                            }
                        });
                        if (isTeamMode && form) {
                            form.querySelectorAll('[name="registration_type"]').forEach((control) => {
                                control.addEventListener('change', syncTeamVisibility);
                            });
                        }
                        renumber();
                        syncTeamVisibility();
                    });
                </script>
                @endPushOnce
            @endif
            <button class="w-full rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-4 font-bold text-white shadow-md shadow-indigo-500/20 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">Gửi đăng ký</button>
        </form>
        </div>
    </div>
</section>
@endsection
