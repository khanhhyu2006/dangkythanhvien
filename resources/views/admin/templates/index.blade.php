@extends('layouts.admin')
@section('title','Mẫu tài liệu')
@section('content')
@php
    $quickPurposes = ['custom', 'event', 'member', 'household', 'survey', 'competition'];
    $purposeLabels = [
        'custom' => 'Thiết kế riêng',
        'event' => 'Sự kiện',
        'member' => 'Tuyển thành viên',
        'household' => 'Đăng ký theo hộ',
        'survey' => 'Khảo sát',
        'competition' => 'Thi đấu',
        'other' => 'Tùy chỉnh',
    ];
    $friendlyTags = [
        '{{ten_dot_dang_ky}}' => 'Tên chiến dịch',
        '{{ngay_xuat}}' => 'Ngày xuất',
        '{{tong_so_luong}}' => 'Tổng số lượng',
        '{{tong_da_xac_nhan}}' => 'Số đã duyệt',
        '{{tong_cho_duyet}}' => 'Số chờ duyệt',
        '{{tong_tu_choi}}' => 'Số từ chối',
        '{{bang_danh_sach}}' => 'Bảng danh sách',
        '{{ma_dang_ky}}' => 'Mã đăng ký',
        '{{ho_va_ten}}' => 'Họ và tên',
        '{{so_dien_thoai}}' => 'Số điện thoại',
        '{{email}}' => 'Email',
        '{{ghi_chu}}' => 'Ghi chú',
        '{{trang_thai}}' => 'Trạng thái',
        '{{ma_qr}}' => 'Mã QR',
        '{{ten_ho}}' => 'Tên hộ / đội',
        '{{danh_sach_thanh_vien}}' => 'DS thành viên',
    ];
    $coreTableColumns = [
        'stt' => 'STT',
        'reg_code' => 'Mã ĐK',
        'full_name' => 'Họ và tên',
        'household_name' => 'Tên hộ / nhóm',
        'household_members' => 'Danh sách thành viên',
        'ngay_sinh' => 'Ngày sinh',
        'phone' => 'Số điện thoại',
        'email' => 'Email',
        'status' => 'Trạng thái',
        'checked_in_at' => 'Check-in',
        'note' => 'Ghi chú',
    ];
    $presetColumnLabels = [
        'birth_date' => 'Ngày sinh',
        'gender' => 'Giới tính',
        'address' => 'Địa chỉ',
        'organization' => 'Đơn vị / Công ty',
        'department' => 'Ban / Bộ phận',
        'session' => 'Khung giờ / Ca',
        'meal' => 'Ăn uống',
        'household_size' => 'Số nhân khẩu',
        'residence_status' => 'Tình trạng cư trú',
        'respondent' => 'Người trả lời',
        'age_group' => 'Nhóm tuổi',
        'satisfaction' => 'Mức hài lòng',
        'criteria' => 'Đánh giá tiêu chí',
        'liked' => 'Điểm thích / Cải thiện',
        'feedback' => 'Ý kiến góp ý',
        'registration_type' => 'Hình thức ĐK',
        'team_name' => 'Tên đội / Nhóm',
        'category' => 'Hạng mục',
        'uniform_size' => 'Size áo',
    ];
    $customColumnLabels = [];
    foreach ($presetColumnLabels as $key => $label) {
        if (! array_key_exists($key, $coreTableColumns)) {
            $customColumnLabels[$key] = $label;
        }
    }
    foreach ($campaigns as $campaignItem) {
        foreach ($campaignItem->formFields() as $field) {
            $fieldKey = $field['key'];
            if (! array_key_exists($fieldKey, $coreTableColumns) && ! array_key_exists($fieldKey, $customColumnLabels)) {
                $customColumnLabels[$fieldKey] = $field['label'];
            }
        }
    }
@endphp

<div class="mb-7 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Thiết kế tài liệu</p>
        <h1 class="text-3xl font-bold">Mẫu xuất theo từng mục đích</h1>
    </div>
    <button type="button" onclick="openTemplatePreset('event')" class="w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white sm:w-auto">+ Tạo mẫu theo mục đích</button>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="mb-6 grid grid-cols-2 gap-3 md:grid-cols-3 xl:grid-cols-6">
    @foreach($quickPurposes as $key)
        @php
            $presetMeta = $templatePresets[$key];
            $listMeta = $presetMeta['list'];
        @endphp
        <button type="button" onclick="openTemplatePreset('{{ $key }}')" class="rounded-2xl border bg-white p-4 text-left shadow-sm transition hover:border-indigo-400 hover:bg-indigo-50/40">
            <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                <span>Mẫu nhanh</span>
                <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px]">{{ $listMeta['page_size'] }} {{ $listMeta['orientation'] === 'landscape' ? 'ngang' : 'dọc' }}</span>
            </div>
            <b class="mt-1 block text-base text-slate-900">{{ $presetMeta['label'] }}</b>
            <span class="mt-1 block text-xs text-slate-500">{{ $presetMeta['description'] }}</span>
        </button>
    @endforeach
</div>

<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
@forelse($templates as $template)
<article class="rounded-2xl bg-white p-5 shadow-sm">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-1.5">
            <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $purposeLabels[$template->template_purpose ?: 'event'] ?? 'Tùy chỉnh' }}</span>
            <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ $template->type === 'individual' ? 'Cá nhân' : 'Danh sách' }}</span>
        </div>
        <span class="text-xs text-slate-500">{{ $template->page_size }} · {{ $template->orientation === 'landscape' ? 'Ngang' : 'Dọc' }}</span>
    </div>
    <h2 class="mt-4 text-lg font-bold">{{ $template->name }}</h2>
    <div class="mt-3 rounded-lg border bg-slate-50 p-3 text-xs text-slate-500">{{ Str::limit(strip_tags($template->content_html),120) }}</div>
    <details class="mt-4 rounded-lg border p-3">
        <summary class="cursor-pointer text-sm font-semibold text-indigo-600">Sửa mẫu & merge tags</summary>
        <form method="POST" action="{{ route('admin.templates.update',$template) }}" class="mt-3 space-y-2">
            @csrf @method('PATCH')
            <input name="name" value="{{ $template->name }}" required class="w-full rounded border px-3 py-2 text-sm">
            <select name="template_purpose" class="w-full rounded border px-3 py-2 text-sm">
                @foreach($purposeLabels as $key=>$label)
                    <option value="{{ $key }}" @selected(($template->template_purpose ?: 'event') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="campaign_id" class="w-full rounded border px-3 py-2 text-sm">
                <option value="">Dùng chung cho mọi chiến dịch</option>
                @foreach($campaigns as $campaign)<option value="{{ $campaign->id }}" @selected($template->campaign_id==$campaign->id)>Chỉ dành cho: {{ $campaign->title }}</option>@endforeach
            </select>
            <select name="type" class="w-full rounded border px-3 py-2 text-sm"><option value="list" @selected($template->type==='list')>Danh sách tổng</option><option value="individual" @selected($template->type==='individual')>Từng cá nhân</option></select>
            <div class="grid grid-cols-2 gap-2">
                <select name="page_size" class="rounded border px-3 py-2 text-sm"><option @selected($template->page_size==='A4')>A4</option><option @selected($template->page_size==='A5')>A5</option></select>
                <select name="orientation" class="rounded border px-3 py-2 text-sm"><option value="portrait" @selected($template->orientation==='portrait')>Dọc</option><option value="landscape" @selected($template->orientation==='landscape')>Ngang</option></select>
            </div>
            <button type="button" onclick="applyPresetToEditForm(this)" class="w-full rounded border border-indigo-200 bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100">Nạp bố cục chuẩn theo mục đích & loại đang chọn</button>
            <div class="flex flex-wrap gap-1 text-[11px]">
                @foreach($friendlyTags as $quickTag => $tagLabel)
                    <button type="button" onclick="insertTagInFormTextarea(this, '{{ $quickTag }}')" title="{{ $quickTag }}" class="rounded border bg-slate-50 px-2 py-0.5 font-medium hover:bg-indigo-50 hover:text-indigo-700">+ {{ $tagLabel }}</button>
                @endforeach
            </div>
            <textarea name="content_html" required rows="8" class="w-full rounded border px-3 py-2 font-mono text-xs">{{ $template->content_html }}</textarea>
            <details class="rounded-lg border px-3 py-2">
                <summary class="cursor-pointer text-xs font-semibold text-slate-600">Đầu trang &amp; chân trang (nâng cao — HTML)</summary>
                <div class="mt-2 space-y-2">
                    <textarea name="header_html" rows="2" placeholder="Đầu trang HTML (tùy chọn)" class="w-full rounded border px-3 py-2 font-mono text-xs">{{ $template->header_html }}</textarea>
                    <textarea name="footer_html" rows="2" placeholder="Chân trang HTML (tùy chọn)" class="w-full rounded border px-3 py-2 font-mono text-xs">{{ $template->footer_html }}</textarea>
                </div>
            </details>
            @if($template->type==='list')
            <details class="rounded-lg border p-3 text-xs">
                <summary class="cursor-pointer font-bold text-slate-700">Chọn cột hiển thị trong bảng</summary>
                @foreach($coreTableColumns as $key=>$label)
                    <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="table_columns[]" value="{{ $key }}" @checked(in_array($key, $template->table_columns ?: ['stt','reg_code','full_name','ngay_sinh','phone','status','note'], true))> {{ $label }}</label>
                @endforeach
                @foreach($customColumnLabels as $key=>$label)
                    <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="table_columns[]" value="{{ $key }}" @checked(in_array($key, $template->table_columns ?: [], true))> {{ $label }}</label>
                @endforeach
                <label class="mt-3 flex items-center gap-2 border-t pt-2"><input type="checkbox" name="include_all_statuses" value="1" @checked($template->include_all_statuses)> Xuất mọi trạng thái</label>
            </details>
            @endif
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" @checked($template->is_default)> Mẫu mặc định</label>
            <button class="w-full rounded bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Lưu mẫu</button>
        </form>
    </details>
    <form method="POST" action="{{ route('admin.templates.destroy',$template) }}" class="mt-4" onsubmit="return confirm('Xóa mẫu này?')">@csrf @method('DELETE')<button class="text-sm text-red-600">Xóa mẫu</button></form>
</article>
@empty
<div class="col-span-full rounded-2xl border border-dashed bg-white p-12 text-center text-slate-500">Chưa có mẫu tài liệu.</div>
@endforelse
</div>

<dialog id="templateEditor" class="w-full max-w-6xl rounded-2xl p-0">
    <form method="POST" action="{{ route('admin.templates.store') }}" class="p-6">
        @csrf
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold">Soạn thảo mẫu tài liệu</h2>
                <p id="templatePresetHint" class="text-xs text-slate-500">Chọn mục đích và loại tài liệu để nạp bố cục phù hợp.</p>
            </div>
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg px-2 py-1 hover:bg-slate-100">✕</button>
        </div>
        <div class="mt-5 grid gap-5 lg:grid-cols-4">
            <div class="lg:col-span-1 space-y-3">
                <input name="name" required placeholder="Tên mẫu" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                <select id="templatePurpose" name="template_purpose" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                    @foreach($purposeLabels as $key=>$label)
                        <option value="{{ $key }}">{{ $label }}</option>
                    @endforeach
                </select>
                <select name="campaign_id" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                    <option value="">Dùng chung cho mọi chiến dịch</option>
                    @foreach($campaigns as $campaign)<option value="{{ $campaign->id }}">Chỉ dành cho: {{ $campaign->title }}</option>@endforeach
                </select>
                <select id="templateType" name="type" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                    <option value="list">Danh sách tổng</option>
                    <option value="individual">Từng cá nhân</option>
                </select>
                <div class="grid grid-cols-2 gap-2">
                    <select name="page_size" class="w-full rounded-lg border px-3 py-2.5 text-sm"><option>A4</option><option>A5</option></select>
                    <select name="orientation" class="w-full rounded-lg border px-3 py-2.5 text-sm"><option value="portrait">Khổ dọc</option><option value="landscape">Khổ ngang</option></select>
                </div>
                <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1"> Mẫu mặc định cho chiến dịch</label>
                <details id="listColumnsBox" class="max-h-60 overflow-y-auto rounded-lg border p-3 text-xs">
                    <summary class="cursor-pointer font-bold text-slate-700">Chọn cột hiển thị trong bảng</summary>
                    @foreach($coreTableColumns as $key=>$label)
                        <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="table_columns[]" value="{{ $key }}" @checked(in_array($key, ['stt','reg_code','full_name','ngay_sinh','phone','status','note'], true))> {{ $label }}</label>
                    @endforeach
                    @foreach($customColumnLabels as $key=>$label)
                        <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="table_columns[]" value="{{ $key }}"> {{ $label }}</label>
                    @endforeach
                    <label class="mt-3 flex items-center gap-2 border-t pt-2"><input type="checkbox" name="include_all_statuses" value="1" checked> Xuất mọi trạng thái</label>
                </details>
                <div class="rounded-lg bg-slate-50 p-3 text-xs">
                    <b>Bấm để chèn thông tin tự động</b>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach($friendlyTags as $tag => $tagLabel)
                            <button type="button" onclick="insertTag('{{ $tag }}')" title="{{ $tag }}" class="rounded border bg-white px-2 py-1 text-[11px] font-medium hover:bg-indigo-50 hover:text-indigo-700">+ {{ $tagLabel }}</button>
                        @endforeach
                    </div>
                    <p class="mt-2 text-slate-500">Di chuột lên nút để xem mã kỹ thuật (vd: <code>@{{don_vi}}</code>).</p>
                </div>
            </div>
            <div class="lg:col-span-3 space-y-3">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-t-lg border bg-slate-50 p-2">
                        <div class="flex flex-wrap gap-1">
                            <button type="button" onclick="formatDoc('bold')" class="rounded px-2.5 py-1 text-sm font-bold hover:bg-white" title="In đậm">B</button>
                            <button type="button" onclick="formatDoc('italic')" class="rounded px-2.5 py-1 text-sm italic hover:bg-white" title="In nghiêng">I</button>
                            <button type="button" onclick="formatDoc('underline')" class="rounded px-2.5 py-1 text-sm underline hover:bg-white" title="Gạch chân">U</button>
                            <button type="button" onclick="formatDoc('justifyLeft')" class="rounded px-2 py-1 text-xs hover:bg-white" title="Căn trái">Trái</button>
                            <button type="button" onclick="formatDoc('justifyCenter')" class="rounded px-2 py-1 text-xs hover:bg-white" title="Căn giữa">Giữa</button>
                            <button type="button" onclick="formatDoc('justifyRight')" class="rounded px-2 py-1 text-xs hover:bg-white" title="Căn phải">Phải</button>
                            <button type="button" onclick="formatDoc('insertUnorderedList')" class="rounded px-2 py-1 text-xs hover:bg-white">Danh sách</button>
                        </div>
                        <button type="button" onclick="resetEditorPreset()" class="rounded border border-indigo-200 bg-white px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Khôi phục bố cục mẫu chuẩn</button>
                    </div>
                    <div id="editor" contenteditable="true" class="min-h-96 max-h-[28rem] overflow-y-auto rounded-b-lg border border-t-0 bg-white p-5 outline-none"></div>
                    <textarea id="content_html" name="content_html" hidden></textarea>
                </div>
                <details class="rounded-lg border px-3 py-2">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-600">Đầu trang &amp; chân trang (nâng cao — HTML)</summary>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Đầu trang HTML (tùy chọn)</label>
                            <textarea name="header_html" rows="3" placeholder="Đầu trang HTML (tùy chọn)" class="w-full rounded-lg border px-3 py-2 font-mono text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Chân trang HTML (tùy chọn)</label>
                            <textarea name="footer_html" rows="3" placeholder="Chân trang HTML (tùy chọn)" class="w-full rounded-lg border px-3 py-2 font-mono text-xs"></textarea>
                        </div>
                    </div>
                </details>
            </div>
        </div>
        <button onclick="document.getElementById('content_html').value=document.getElementById('editor').innerHTML" class="mt-5 w-full rounded-xl bg-indigo-600 py-3 font-bold text-white">Lưu mẫu</button>
    </form>
</dialog>

<script>
const templatePurposePresets = @json($templatePresets);

function resolvePreset(purpose, type) {
    const group = templatePurposePresets[purpose] || templatePurposePresets.other;
    const safeType = type === 'individual' ? 'individual' : 'list';
    return { group, variant: group[safeType], safeType };
}

function applyPresetToCreateModal(purpose, type) {
    const dialog = document.getElementById('templateEditor');
    const form = dialog.querySelector('form');
    const { group, variant, safeType } = resolvePreset(purpose, type);

    form.querySelector('[name="template_purpose"]').value = purpose;
    form.querySelector('[name="type"]').value = safeType;
    form.querySelector('[name="name"]').value = variant.name;
    form.querySelector('[name="page_size"]').value = variant.page_size;
    form.querySelector('[name="orientation"]').value = variant.orientation;
    form.querySelector('[name="header_html"]').value = variant.header_html || '';
    form.querySelector('[name="footer_html"]').value = variant.footer_html || '';
    document.getElementById('editor').innerHTML = variant.content_html || '';
    document.getElementById('templatePresetHint').textContent = `${group.label} · ${group.description} (${variant.page_size} ${variant.orientation === 'landscape' ? 'ngang' : 'dọc'})`;

    const listBox = document.getElementById('listColumnsBox');
    if (listBox) {
        listBox.classList.toggle('hidden', safeType === 'individual');
    }

    if (safeType === 'list') {
        form.querySelectorAll('[name="table_columns[]"]').forEach((checkbox) => {
            checkbox.checked = (variant.columns || []).includes(checkbox.value);
        });
    }
}

function openTemplatePreset(purpose, type = 'list') {
    const dialog = document.getElementById('templateEditor');
    applyPresetToCreateModal(purpose, type);
    if (!dialog.open) {
        dialog.showModal();
    }
}

function resetEditorPreset() {
    const purpose = document.getElementById('templatePurpose').value;
    const type = document.getElementById('templateType').value;
    applyPresetToCreateModal(purpose, type);
}

function applyPresetToEditForm(button) {
    const form = button.closest('form');
    if (!form) return;
    const purpose = form.querySelector('[name="template_purpose"]')?.value || 'other';
    const type = form.querySelector('[name="type"]')?.value || 'list';
    const { group, variant, safeType } = resolvePreset(purpose, type);
    if (!confirm(`Ghi đè bố cục hiện tại bằng mẫu chuẩn "${group.label}" (${safeType === 'individual' ? 'Từng cá nhân' : 'Danh sách'})?`)) {
        return;
    }
    form.querySelector('[name="page_size"]').value = variant.page_size;
    form.querySelector('[name="orientation"]').value = variant.orientation;
    form.querySelector('[name="header_html"]').value = variant.header_html || '';
    form.querySelector('[name="content_html"]').value = variant.content_html || '';
    form.querySelector('[name="footer_html"]').value = variant.footer_html || '';
    if (safeType === 'list') {
        form.querySelectorAll('[name="table_columns[]"]').forEach((checkbox) => {
            checkbox.checked = (variant.columns || []).includes(checkbox.value);
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const purposeSelect = document.getElementById('templatePurpose');
    const typeSelect = document.getElementById('templateType');
    if (purposeSelect && typeSelect) {
        purposeSelect.addEventListener('change', () => applyPresetToCreateModal(purposeSelect.value, typeSelect.value));
        typeSelect.addEventListener('change', () => applyPresetToCreateModal(purposeSelect.value, typeSelect.value));
    }
});

function formatDoc(c){document.execCommand(c,false,null)}
function insertTag(t){
    const editor = document.getElementById('editor');
    if (!editor) return;
    editor.focus();
    const selection = window.getSelection();
    if (selection && selection.rangeCount > 0) {
        const range = selection.getRangeAt(0);
        if (editor.contains(range.commonAncestorContainer)) {
            range.deleteContents();
            const textNode = document.createTextNode(t);
            range.insertNode(textNode);
            range.setStartAfter(textNode);
            range.collapse(true);
            selection.removeAllRanges();
            selection.addRange(range);
            return;
        }
    }
    editor.appendChild(document.createTextNode(t));
}
function insertTagInFormTextarea(button, tag){
    const form = button.closest('form');
    const textarea = form?.querySelector('textarea[name="content_html"]');
    if (!textarea) return;
    const start = textarea.selectionStart ?? textarea.value.length;
    const end = textarea.selectionEnd ?? textarea.value.length;
    textarea.value = textarea.value.slice(0, start) + tag + textarea.value.slice(end);
    textarea.focus();
    textarea.setSelectionRange(start + tag.length, start + tag.length);
}
</script>
@endsection
