@extends('layouts.admin')
@section('title', 'Mẫu tài liệu')
@section('content')
@php
    $purposeLabels = collect($templatePresets)->mapWithKeys(fn (array $item, string $key): array => [$key => $item['label']])->all();
    $quickPurposes = ['custom', 'event', 'member', 'household', 'survey', 'competition'];
    $friendlyTags = [
        '{{ten_chien_dich}}' => 'Tên chiến dịch',
        '{{ma_dang_ky}}' => 'Mã đăng ký',
        '{{ho_ten}}' => 'Họ và tên',
        '{{ngay_sinh}}' => 'Ngày sinh',
        '{{so_dien_thoai}}' => 'Số điện thoại',
        '{{email}}' => 'Email',
        '{{don_vi}}' => 'Đơn vị / Lớp',
        '{{trang_thai}}' => 'Trạng thái',
        '{{ngay_hien_tai}}' => 'Ngày hiện tại',
        '{{tong_so}}' => 'Tổng số đăng ký',
        '{{bang_danh_sach}}' => 'Bảng danh sách người ĐK',
        '{{danh_sach_thanh_vien}}' => 'Danh sách thành viên',
        '{{ma_qr}}' => 'Mã QR check-in',
    ];
    $coreTableColumns = [
        'stt' => 'STT',
        'reg_code' => 'Mã đăng ký',
        'full_name' => 'Họ và tên',
        'ngay_sinh' => 'Ngày sinh',
        'phone' => 'Số điện thoại',
        'email' => 'Email',
        'status' => 'Trạng thái',
        'note' => 'Ghi chú',
        'created_at' => 'Ngày đăng ký',
    ];
    $customColumnLabels = [
        'don_vi' => 'Đơn vị / Khoa / Lớp',
        'chuc_vu' => 'Chức vụ / Vai trò',
        'dia_chi' => 'Địa chỉ',
        'gioi_tinh' => 'Giới tính',
        'so_nguoi' => 'Số người tham dự',
        'danh_sach_thanh_vien' => 'Danh sách thành viên',
        'noi_dung_chi_tiet' => 'Nội dung chi tiết',
    ];
    foreach ($campaigns as $campaignItem) {
        foreach ($campaignItem->formFields() as $field) {
            $fieldKey = $field['key'];
            if (! array_key_exists($fieldKey, $coreTableColumns) && ! array_key_exists($fieldKey, $customColumnLabels)) {
                $customColumnLabels[$fieldKey] = $field['label'];
            }
        }
    }
    $firstCampaignId = $campaigns->first()?->id;
@endphp

<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Thiết kế biểu mẫu &amp; tài liệu xuất</p>
        <h1 class="text-2xl font-bold sm:text-3xl">Mẫu tài liệu theo từng mục đích</h1>
        <p class="mt-1 text-xs text-slate-500">1. Chọn nhanh mẫu có sẵn → 2. Sửa chữ &amp; bấm chèn thông tin tự động (như Word) → 3. Lưu để in / xuất PDF &amp; Word.</p>
    </div>
    <button type="button" onclick="openTemplatePreset('event', 'list')" class="w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white hover:bg-indigo-700 sm:w-auto">+ Tạo mẫu mới</button>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="mb-6">
    <div class="mb-2.5 flex flex-wrap items-center justify-between gap-2">
        <h2 class="text-sm font-bold text-slate-700">Chọn nhanh mẫu có sẵn để tạo ngay</h2>
        <span class="text-xs text-slate-500">Bấm chọn kiểu <b>Danh sách tổng</b> hoặc <b>Phiếu cá nhân</b></span>
    </div>
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 md:grid-cols-3 xl:grid-cols-6">
        @foreach($quickPurposes as $key)
            @php
                $presetMeta = $templatePresets[$key];
                $listMeta = $presetMeta['list'];
            @endphp
            <div class="flex flex-col justify-between rounded-2xl border bg-white p-4 shadow-sm transition hover:border-indigo-300">
                <div>
                    <div class="flex items-center justify-between gap-2 text-[11px] text-slate-500">
                        <span>Mẫu nhanh</span>
                        <span class="rounded bg-slate-100 px-1.5 py-0.5 font-mono text-[10px]">{{ $listMeta['page_size'] }} {{ $listMeta['orientation'] === 'landscape' ? 'ngang' : 'dọc' }}</span>
                    </div>
                    <b class="mt-1 block text-base text-slate-900">{{ $presetMeta['label'] }}</b>
                    <span class="mt-1 block text-xs leading-relaxed text-slate-500">{{ $presetMeta['description'] }}</span>
                </div>
                <div class="mt-3 grid grid-cols-2 gap-1.5 pt-2">
                    <button type="button" onclick="openTemplatePreset('{{ $key }}', 'list')" class="rounded-lg border border-indigo-200 bg-indigo-50 px-2 py-1.5 text-center text-[11px] font-semibold text-indigo-700 hover:bg-indigo-100">+ Danh sách</button>
                    <button type="button" onclick="openTemplatePreset('{{ $key }}', 'individual')" class="rounded-lg border border-slate-200 bg-slate-50 px-2 py-1.5 text-center text-[11px] font-semibold text-slate-700 hover:bg-slate-100">+ Phiếu cá nhân</button>
                </div>
            </div>
        @endforeach
    </div>
</div>

<div class="mb-4 flex flex-wrap items-center justify-between gap-3">
    <h2 class="text-base font-bold text-slate-800">Các mẫu đã lưu ({{ $templates->total() }})</h2>
    <div class="flex flex-wrap gap-1.5 text-xs">
        <button type="button" data-template-filter="all" class="template-filter-btn rounded-full bg-slate-900 px-3 py-1.5 font-semibold text-white">Tất cả</button>
        <button type="button" data-template-filter="list" class="template-filter-btn rounded-full border bg-white px-3 py-1.5 font-semibold text-slate-600 hover:bg-slate-50">Danh sách tổng</button>
        <button type="button" data-template-filter="individual" class="template-filter-btn rounded-full border bg-white px-3 py-1.5 font-semibold text-slate-600 hover:bg-slate-50">Phiếu cá nhân</button>
    </div>
</div>

<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
@forelse($templates as $template)
    @php
        $templatePayload = [
            'id' => $template->id,
            'update_url' => route('admin.templates.update', $template),
            'name' => $template->name,
            'template_purpose' => $template->template_purpose ?: 'event',
            'campaign_id' => $template->campaign_id ? (string) $template->campaign_id : '',
            'type' => $template->type,
            'page_size' => $template->page_size,
            'orientation' => $template->orientation,
            'is_default' => (bool) $template->is_default,
            'include_all_statuses' => (bool) $template->include_all_statuses,
            'table_columns' => $template->table_columns ?: ['stt', 'reg_code', 'full_name', 'ngay_sinh', 'phone', 'status', 'note'],
            'content_html' => $template->content_html,
            'header_html' => (string) ($template->header_html ?? ''),
            'footer_html' => (string) ($template->footer_html ?? ''),
        ];
    @endphp
    <article class="template-card flex flex-col justify-between rounded-2xl border border-slate-200/80 bg-white p-5 shadow-sm" data-type="{{ $template->type }}">
        <div>
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="rounded-full bg-indigo-50 px-2.5 py-1 text-xs font-semibold text-indigo-700">{{ $purposeLabels[$template->template_purpose ?: 'event'] ?? 'Tùy chỉnh' }}</span>
                    <span class="rounded-full bg-slate-100 px-2.5 py-1 text-xs">{{ $template->type === 'individual' ? 'Phiếu cá nhân' : 'Danh sách tổng' }}</span>
                    @if($template->is_default)
                        <span class="rounded-full bg-emerald-50 px-2.5 py-1 text-xs font-semibold text-emerald-700">Mặc định</span>
                    @endif
                </div>
                <span class="text-xs text-slate-500">{{ $template->page_size }} · {{ $template->orientation === 'landscape' ? 'Ngang' : 'Dọc' }}</span>
            </div>
            <h3 class="mt-3 text-lg font-bold text-slate-900">{{ $template->name }}</h3>
            @if($template->campaign)
                <p class="mt-1 text-xs text-indigo-600">Áp dụng riêng cho: {{ $template->campaign->title }}</p>
            @else
                <p class="mt-1 text-xs text-slate-500">Dùng chung cho mọi chiến dịch</p>
            @endif
            <div class="mt-3 rounded-xl border bg-slate-50 p-3 text-xs leading-relaxed text-slate-600">
                {{ Str::limit(trim(preg_replace('/\s+/', ' ', strip_tags($template->content_html)) ?? ''), 130) ?: 'Mẫu trống' }}
            </div>
        </div>

        <div class="mt-4 space-y-2 border-t pt-3">
            <div class="grid grid-cols-2 gap-2">
                <button type="button" onclick='openTemplateEdit(@json($templatePayload))' class="rounded-xl bg-indigo-600 px-3 py-2 text-xs font-semibold text-white hover:bg-indigo-700">Chỉnh sửa trực quan</button>
                <button type="button" onclick='openTemplateClone(@json($templatePayload))' class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-100">Nhân bản mẫu</button>
            </div>
            <div class="flex items-center justify-between gap-2 pt-1 text-xs">
                @if($firstCampaignId)
                    <a href="{{ route('admin.campaigns.preview', [$template->campaign_id ?: $firstCampaignId, $template->id]) }}" target="_blank" rel="noopener" class="font-semibold text-indigo-600 hover:underline">Xem trước bản in ↗</a>
                @else
                    <span class="text-slate-400">Tạo chiến dịch để xem trước</span>
                @endif
                <form method="POST" action="{{ route('admin.templates.destroy', $template) }}" onsubmit="return confirm('Xóa mẫu tài liệu này?')">
                    @csrf
                    @method('DELETE')
                    <button class="font-semibold text-red-600 hover:underline">Xóa mẫu</button>
                </form>
            </div>
        </div>
    </article>
@empty
    <div class="col-span-full rounded-2xl border border-dashed bg-white p-12 text-center text-slate-500">Chưa có mẫu tài liệu. Hãy bấm chọn một mẫu nhanh ở trên để tạo ngay!</div>
@endforelse
</div>

<div class="mt-6">{{ $templates->links() }}</div>

<dialog id="templateEditor" class="w-full max-w-6xl rounded-2xl p-0">
    <form id="templateEditorForm" method="POST" action="{{ route('admin.templates.store') }}" class="p-4 sm:p-6">
        @csrf
        <input type="hidden" name="_method" id="templateFormMethod" value="POST">

        <div class="flex items-start justify-between gap-3">
            <div>
                <h2 id="templateModalTitle" class="text-lg font-bold sm:text-xl">Soạn thảo mẫu tài liệu</h2>
                <p id="templatePresetHint" class="text-xs text-slate-500">Chọn mục đích và loại tài liệu để nạp bố cục phù hợp.</p>
            </div>
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg px-2.5 py-1 text-lg hover:bg-slate-100">✕</button>
        </div>

        <div class="mt-5 grid gap-5 lg:grid-cols-12">
            <div class="space-y-3 lg:col-span-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tên mẫu tài liệu</label>
                    <input name="name" id="templateNameInput" required placeholder="Ví dụ: Danh sách tham dự sự kiện" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-sm">
                </div>
                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-1">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Mục đích sử dụng</label>
                        <select id="templatePurpose" name="template_purpose" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-sm">
                            @foreach($purposeLabels as $key=>$label)
                                <option value="{{ $key }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Loại mẫu xuất</label>
                        <select id="templateType" name="type" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-sm">
                            <option value="list">Danh sách tổng (nhiều người)</option>
                            <option value="individual">Phiếu từng cá nhân (1 người)</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Áp dụng cho chiến dịch</label>
                    <select id="templateCampaignId" name="campaign_id" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-sm">
                        <option value="">Dùng chung cho mọi chiến dịch</option>
                        @foreach($campaigns as $campaign)
                            <option value="{{ $campaign->id }}">Chỉ dành cho: {{ $campaign->title }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Khổ giấy</label>
                        <select id="templatePageSize" name="page_size" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-sm"><option>A4</option><option>A5</option></select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Hướng giấy</label>
                        <select id="templateOrientation" name="orientation" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-sm"><option value="portrait">Khổ dọc</option><option value="landscape">Khổ ngang</option></select>
                    </div>
                </div>
                <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-sm">
                    <input type="checkbox" id="templateIsDefault" name="is_default" value="1"> Đặt làm mẫu mặc định
                </label>

                <details id="listColumnsBox" class="max-h-60 overflow-y-auto rounded-xl border p-3 text-xs">
                    <summary class="cursor-pointer font-bold text-slate-700">Chọn cột hiển thị trong bảng</summary>
                    <div class="mt-2 flex gap-2">
                        <button type="button" onclick="toggleAllListColumns(true)" class="rounded border bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100">Chọn tất cả</button>
                        <button type="button" onclick="toggleAllListColumns(false)" class="rounded border bg-slate-50 px-2 py-1 text-[11px] font-semibold text-slate-600 hover:bg-slate-100">Bỏ chọn</button>
                    </div>
                    @foreach($coreTableColumns as $key=>$label)
                        <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="table_columns[]" value="{{ $key }}" @checked(in_array($key, ['stt','reg_code','full_name','ngay_sinh','phone','status','note'], true))> {{ $label }}</label>
                    @endforeach
                    @foreach($customColumnLabels as $key=>$label)
                        <label class="mt-2 flex items-center gap-2"><input type="checkbox" name="table_columns[]" value="{{ $key }}"> {{ $label }}</label>
                    @endforeach
                    <label class="mt-3 flex items-center gap-2 border-t pt-2"><input type="checkbox" id="templateIncludeAllStatuses" name="include_all_statuses" value="1" checked> Xuất mọi trạng thái</label>
                </details>

                <div class="rounded-xl bg-indigo-50/70 p-3 text-xs">
                    <b class="text-indigo-900">Bấm để chèn thông tin tự động</b>
                    <div class="mt-2 flex flex-wrap gap-1.5">
                        @foreach($friendlyTags as $tag => $tagLabel)
                            <button type="button" onclick="insertTag('{{ $tag }}')" title="{{ $tag }}" class="rounded-lg border border-indigo-200 bg-white px-2 py-1 text-[11px] font-medium text-indigo-700 hover:bg-indigo-100">+ {{ $tagLabel }}</button>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="space-y-3 lg:col-span-8">
                <div>
                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-t-xl border bg-slate-50 p-2">
                        <div class="flex flex-wrap gap-1">
                            <button type="button" onclick="formatDoc('bold')" class="rounded px-2.5 py-1 text-sm font-bold hover:bg-white" title="In đậm">B</button>
                            <button type="button" onclick="formatDoc('italic')" class="rounded px-2.5 py-1 text-sm italic hover:bg-white" title="In nghiêng">I</button>
                            <button type="button" onclick="formatDoc('underline')" class="rounded px-2.5 py-1 text-sm underline hover:bg-white" title="Gạch chân">U</button>
                            <button type="button" onclick="formatBlock('h2')" class="rounded px-2 py-1 text-xs font-bold hover:bg-white" title="Tiêu đề lớn">Tiêu đề</button>
                            <button type="button" onclick="formatDoc('justifyLeft')" class="rounded px-2 py-1 text-xs hover:bg-white" title="Căn trái">Trái</button>
                            <button type="button" onclick="formatDoc('justifyCenter')" class="rounded px-2 py-1 text-xs hover:bg-white" title="Căn giữa">Giữa</button>
                            <button type="button" onclick="formatDoc('justifyRight')" class="rounded px-2 py-1 text-xs hover:bg-white" title="Căn phải">Phải</button>
                            <button type="button" onclick="formatDoc('insertUnorderedList')" class="rounded px-2 py-1 text-xs hover:bg-white">Danh sách</button>
                            <button type="button" onclick="insertSampleTable()" class="rounded px-2 py-1 text-xs font-semibold text-indigo-700 hover:bg-white">+ Kẻ bảng</button>
                            <button type="button" onclick="formatDoc('insertHorizontalRule')" class="rounded px-2 py-1 text-xs hover:bg-white">+ Đường kẻ</button>
                            <button type="button" onclick="formatDoc('removeFormat')" class="rounded px-2 py-1 text-xs text-slate-500 hover:bg-white">Xóa định dạng</button>
                        </div>
                        <button type="button" onclick="resetEditorPreset()" class="rounded-lg border border-indigo-200 bg-white px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Nạp lại bố cục chuẩn</button>
                    </div>
                    <div id="editor" contenteditable="true" class="min-h-80 max-h-[28rem] overflow-y-auto rounded-b-xl border border-t-0 bg-white p-4 outline-none sm:min-h-96 sm:p-5"></div>
                    <textarea id="content_html" name="content_html" hidden></textarea>
                </div>

                <details class="rounded-xl border px-3 py-2">
                    <summary class="cursor-pointer text-xs font-semibold text-slate-600">Đầu trang &amp; chân trang khi in (tùy chọn nâng cao)</summary>
                    <div class="mt-3 space-y-3">
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Đầu trang khi in</label>
                            <textarea id="templateHeaderHtml" name="header_html" rows="2" placeholder="Tùy chọn: nội dung đầu trang" class="w-full rounded-lg border px-3 py-2 font-mono text-xs"></textarea>
                        </div>
                        <div>
                            <label class="mb-1 block text-xs font-semibold text-slate-600">Chân trang khi in</label>
                            <textarea id="templateFooterHtml" name="footer_html" rows="2" placeholder="Tùy chọn: nội dung chân trang" class="w-full rounded-lg border px-3 py-2 font-mono text-xs"></textarea>
                        </div>
                    </div>
                </details>
            </div>
        </div>

        <button type="submit" id="templateSubmitBtn" class="mt-5 w-full rounded-xl bg-indigo-600 py-3 font-bold text-white hover:bg-indigo-700">Lưu mẫu tài liệu</button>
    </form>
</dialog>

<script>
const templatePurposePresets = @json($templatePresets);
const templateStoreUrl = @json(route('admin.templates.store'));

function resolvePreset(purpose, type) {
    const group = templatePurposePresets[purpose] || templatePurposePresets.other;
    const safeType = type === 'individual' ? 'individual' : 'list';
    return { group, variant: group[safeType], safeType };
}

function toggleListBox(type) {
    const listBox = document.getElementById('listColumnsBox');
    if (listBox) {
        listBox.classList.toggle('hidden', type === 'individual');
    }
}

function toggleAllListColumns(checked) {
    document.querySelectorAll('#templateEditorForm [name="table_columns[]"]').forEach((checkbox) => {
        checkbox.checked = checked;
    });
}

function applyPresetToCreateModal(purpose, type) {
    const form = document.getElementById('templateEditorForm');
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

    toggleListBox(safeType);

    if (safeType === 'list') {
        form.querySelectorAll('[name="table_columns[]"]').forEach((checkbox) => {
            checkbox.checked = (variant.columns || []).includes(checkbox.value);
        });
    }
}

function openTemplatePreset(purpose, type = 'list') {
    const dialog = document.getElementById('templateEditor');
    const form = document.getElementById('templateEditorForm');
    form.action = templateStoreUrl;
    document.getElementById('templateFormMethod').value = 'POST';
    document.getElementById('templateModalTitle').textContent = 'Tạo mẫu tài liệu mới';
    document.getElementById('templateSubmitBtn').textContent = 'Tạo mẫu tài liệu';
    document.getElementById('templateCampaignId').value = '';
    document.getElementById('templateIsDefault').checked = false;
    document.getElementById('templateIncludeAllStatuses').checked = true;

    applyPresetToCreateModal(purpose, type);
    if (!dialog.open) {
        dialog.showModal();
    }
}

function populateModalFromPayload(payload) {
    const form = document.getElementById('templateEditorForm');
    document.getElementById('templateNameInput').value = payload.name || '';
    document.getElementById('templatePurpose').value = payload.template_purpose || 'event';
    document.getElementById('templateCampaignId').value = payload.campaign_id || '';
    document.getElementById('templateType').value = payload.type || 'list';
    document.getElementById('templatePageSize').value = payload.page_size || 'A4';
    document.getElementById('templateOrientation').value = payload.orientation || 'portrait';
    document.getElementById('templateIsDefault').checked = Boolean(payload.is_default);
    document.getElementById('templateIncludeAllStatuses').checked = Boolean(payload.include_all_statuses);
    document.getElementById('templateHeaderHtml').value = payload.header_html || '';
    document.getElementById('templateFooterHtml').value = payload.footer_html || '';
    document.getElementById('editor').innerHTML = payload.content_html || '';

    toggleListBox(payload.type);
    const selectedCols = Array.isArray(payload.table_columns) ? payload.table_columns : [];
    form.querySelectorAll('[name="table_columns[]"]').forEach((checkbox) => {
        checkbox.checked = selectedCols.includes(checkbox.value);
    });
}

function openTemplateEdit(payload) {
    const dialog = document.getElementById('templateEditor');
    const form = document.getElementById('templateEditorForm');
    form.action = payload.update_url;
    document.getElementById('templateFormMethod').value = 'PATCH';
    document.getElementById('templateModalTitle').textContent = 'Chỉnh sửa mẫu tài liệu';
    document.getElementById('templatePresetHint').textContent = 'Chỉnh sửa trực tiếp nội dung bên dưới giống như Word rồi bấm Lưu thay đổi.';
    document.getElementById('templateSubmitBtn').textContent = 'Lưu thay đổi';

    populateModalFromPayload(payload);
    if (!dialog.open) {
        dialog.showModal();
    }
}

function openTemplateClone(payload) {
    const dialog = document.getElementById('templateEditor');
    const form = document.getElementById('templateEditorForm');
    form.action = templateStoreUrl;
    document.getElementById('templateFormMethod').value = 'POST';
    document.getElementById('templateModalTitle').textContent = 'Nhân bản thành mẫu mới';
    document.getElementById('templatePresetHint').textContent = 'Đặt tên mới và chỉnh sửa nội dung từ mẫu gốc.';
    document.getElementById('templateSubmitBtn').textContent = 'Tạo bản sao';

    populateModalFromPayload({
        ...payload,
        name: `Bản sao - ${payload.name || ''}`,
        is_default: false,
    });
    if (!dialog.open) {
        dialog.showModal();
    }
}

function resetEditorPreset() {
    const purpose = document.getElementById('templatePurpose').value;
    const type = document.getElementById('templateType').value;
    if (!confirm('Nạp lại bố cục chuẩn sẽ thay thế nội dung đang soạn trong khung. Tiếp tục?')) {
        return;
    }
    applyPresetToCreateModal(purpose, type);
}

document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('templateEditorForm');
    const purposeSelect = document.getElementById('templatePurpose');
    const typeSelect = document.getElementById('templateType');

    if (form) {
        form.addEventListener('submit', () => {
            document.getElementById('content_html').value = document.getElementById('editor').innerHTML;
        });
    }

    if (purposeSelect && typeSelect) {
        purposeSelect.addEventListener('change', () => {
            if (document.getElementById('templateFormMethod').value === 'POST') {
                applyPresetToCreateModal(purposeSelect.value, typeSelect.value);
            }
        });
        typeSelect.addEventListener('change', () => {
            toggleListBox(typeSelect.value);
            if (document.getElementById('templateFormMethod').value === 'POST') {
                applyPresetToCreateModal(purposeSelect.value, typeSelect.value);
            }
        });
    }

    document.querySelectorAll('.template-filter-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const filter = btn.dataset.templateFilter;
            document.querySelectorAll('.template-filter-btn').forEach((other) => {
                const active = other === btn;
                other.classList.toggle('bg-slate-900', active);
                other.classList.toggle('text-white', active);
                other.classList.toggle('bg-white', !active);
                other.classList.toggle('text-slate-600', !active);
                other.classList.toggle('border', !active);
            });
            document.querySelectorAll('.template-card').forEach((card) => {
                card.classList.toggle('hidden', filter !== 'all' && card.dataset.type !== filter);
            });
        });
    });
});

function formatDoc(c) {
    document.execCommand(c, false, null);
}

function formatBlock(tag) {
    document.execCommand('formatBlock', false, tag);
}

function insertHtmlAtCursor(html) {
    const editor = document.getElementById('editor');
    if (!editor) return;
    editor.focus();
    document.execCommand('insertHTML', false, html);
}

function insertSampleTable() {
    insertHtmlAtCursor(
        '<table style="width:100%;border-collapse:collapse;margin:10px 0;" border="1">' +
        '<tr><th style="padding:6px;background:#f8fafc;">Cột 1</th><th style="padding:6px;background:#f8fafc;">Cột 2</th><th style="padding:6px;background:#f8fafc;">Cột 3</th></tr>' +
        '<tr><td style="padding:6px;">Nội dung</td><td style="padding:6px;">Nội dung</td><td style="padding:6px;">Nội dung</td></tr>' +
        '</table><p></p>'
    );
}

function insertTag(t) {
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
</script>
@endsection
