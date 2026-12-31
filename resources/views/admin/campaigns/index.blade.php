@extends('layouts.admin')
@section('title','Quản lý chiến dịch')
@section('content')
<div class="mb-5 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Tổng quan</p>
        <h1 class="text-3xl font-bold">Chiến dịch đăng ký</h1>
    </div>
    <button onclick="document.getElementById('createCampaign').showModal()" class="w-full rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white hover:bg-indigo-700 sm:w-auto">+ Tạo chiến dịch</button>
</div>
<form method="GET" action="{{ route('admin.campaigns.index') }}" class="mb-6 flex flex-wrap items-center gap-2">
    <input name="q" value="{{ $search }}" placeholder="Tìm tên, đường dẫn, mô tả..." class="w-full basis-full rounded-xl border bg-white px-4 py-2.5 text-sm sm:min-w-56 sm:basis-auto sm:flex-1 md:max-w-sm">
    <select name="status" class="rounded-xl border bg-white px-3 py-2.5 text-sm">
        <option value="">Tất cả trạng thái</option>
        <option value="open" @selected($status === 'open')>Đang mở</option>
        <option value="draft" @selected($status === 'draft')>Nháp</option>
        <option value="closed" @selected($status === 'closed')>Đã đóng</option>
    </select>
    <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Lọc</button>
    @if($search !== '' || $status !== '')
        <a href="{{ route('admin.campaigns.index') }}" class="rounded-xl border bg-white px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">Xóa lọc</a>
    @endif
</form>
@if($errors->any())<div class="mb-5 rounded-xl bg-red-50 p-4 text-red-700">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
@forelse($campaigns as $campaign)
<article class="flex flex-col justify-between overflow-hidden rounded-2xl border border-slate-200/80 bg-white shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md">
    <div class="h-1.5 w-full {{ $campaign->status === 'open' ? 'bg-gradient-to-r from-emerald-500 to-teal-500' : ($campaign->status === 'draft' ? 'bg-amber-400' : 'bg-slate-300') }}"></div>
    <div class="flex flex-1 flex-col justify-between p-5">
    <div>
        @php
            $statusMeta = [
                'open' => ['label' => 'Đang mở', 'class' => 'bg-emerald-50 text-emerald-700'],
                'draft' => ['label' => 'Nháp', 'class' => 'bg-amber-50 text-amber-700'],
                'closed' => ['label' => 'Đã đóng', 'class' => 'bg-slate-100 text-slate-600'],
            ][$campaign->status] ?? ['label' => $campaign->status, 'class' => 'bg-slate-100 text-slate-600'];
            $purposeLabels = ['custom'=>'Thiết kế riêng','event'=>'Tham gia sự kiện','member'=>'Tuyển thành viên','household'=>'Đăng ký theo hộ','survey'=>'Khảo sát / ý kiến','competition'=>'Thi đấu / cuộc thi','other'=>'Tùy chỉnh'];
        @endphp
        <div class="flex items-start justify-between gap-2">
            <div class="flex flex-wrap items-center gap-2">
                <span class="rounded-full px-3 py-1 text-xs font-bold {{ $statusMeta['class'] }}">{{ $statusMeta['label'] }}</span>
                <span class="text-xs font-medium text-indigo-600">{{ $purposeLabels[$campaign->form_purpose ?: 'event'] }}</span>
            </div>
            <span class="whitespace-nowrap text-sm font-medium text-slate-500">{{ $campaign->active_registrations_count }}{{ $campaign->max_slots ? '/'.$campaign->max_slots : '' }} người</span>
        </div>
        <h2 class="mt-4 text-lg font-bold text-slate-900">{{ $campaign->title }}</h2>
        <p class="mt-1.5 line-clamp-2 min-h-10 text-sm {{ $campaign->description ? 'text-slate-500' : 'italic text-slate-400' }}">{{ $campaign->description ?: 'Chưa có mô tả.' }}</p>
    </div>

    <div class="mt-5 space-y-2.5">
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-3 py-2.5 text-center text-sm font-semibold text-white shadow-xs transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">Quản lý danh sách</a>
            <button type="button"
                data-title="{{ $campaign->title }}"
                data-url="{{ route('public.register', $campaign->slug) }}"
                data-qr="{{ route('admin.campaigns.qr', $campaign) }}"
                data-download="{{ route('admin.campaigns.qr', [$campaign, 'download' => 1]) }}"
                class="open-campaign-qr rounded-xl border border-slate-300 px-3 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50">Chia sẻ / QR</button>
        </div>
        <div class="grid grid-cols-2 gap-2">
            <a href="{{ route('admin.campaigns.checkin', $campaign) }}" class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 text-center text-xs font-semibold text-emerald-700 hover:bg-emerald-100/70">Check-in QR</a>
            <a href="{{ route('admin.campaigns.report', $campaign) }}" class="rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 text-center text-xs font-semibold text-slate-700 hover:bg-slate-100">Xem báo cáo</a>
        </div>
        @php
            $defaultTemplate = $campaign->templates
                ->where('campaign_id', $campaign->id)
                ->where('type', 'list')
                ->firstWhere('is_default', true)
                ?? $campaign->templates->where('campaign_id', $campaign->id)->firstWhere('type', 'list')
                ?? $campaign->templates->firstWhere('is_default', true)
                ?? $campaign->templates->first()
                ?? $globalDefaultTemplate;
        @endphp
        <details class="rounded-xl border border-slate-200 px-3 py-2">
            <summary class="cursor-pointer text-xs font-semibold text-slate-600">Xuất danh sách (In / PDF / Word / Excel)</summary>
            <div class="mt-2.5 grid grid-cols-4 gap-2 pb-1">
                @if($defaultTemplate)
                    <a href="{{ route('admin.campaigns.preview', [$campaign, $defaultTemplate]) }}" target="_blank" class="rounded-lg bg-slate-800 px-2 py-2 text-center text-xs font-semibold text-white" title="Xem trước và in">In</a>
                    <a href="{{ route('admin.campaigns.export.pdf', [$campaign, 'template_id' => $defaultTemplate->id]) }}" class="rounded-lg bg-red-600 px-2 py-2 text-center text-xs font-semibold text-white">PDF</a>
                    <a href="{{ route('admin.campaigns.export.docx', [$campaign, 'template_id' => $defaultTemplate->id]) }}" class="rounded-lg bg-blue-600 px-2 py-2 text-center text-xs font-semibold text-white">Word</a>
                @else
                    <a href="{{ route('admin.templates.index') }}" class="col-span-3 rounded-lg border border-indigo-200 px-2 py-2 text-center text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Tạo mẫu xuất</a>
                @endif
                <a href="{{ route('admin.campaigns.export.xlsx', $campaign) }}" class="rounded-lg bg-emerald-600 px-2 py-2 text-center text-xs font-semibold text-white">Excel</a>
            </div>
        </details>
        <details class="rounded-xl border border-slate-200 px-3 py-2">
            <summary class="cursor-pointer text-xs font-semibold text-slate-600">Sửa nhanh / Nhân bản / Xóa</summary>
        <form method="POST" action="{{ route('admin.campaigns.update',$campaign) }}" class="mt-3 space-y-2.5">
            @csrf @method('PATCH')
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Tên chiến dịch</label>
                <input name="title" value="{{ $campaign->title }}" required class="w-full rounded-lg border px-3 py-2 text-sm" placeholder="Tên chiến dịch">
            </div>
            <div class="grid grid-cols-2 gap-2">
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">Trạng thái</label>
                    <select name="status" class="w-full rounded-lg border px-3 py-2 text-sm">
                        @foreach(['draft'=>'Nháp','open'=>'Mở','closed'=>'Đóng'] as $key=>$label)<option value="{{ $key }}" @selected($campaign->status==$key)>{{ $label }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-[11px] font-semibold text-slate-500">Giới hạn chỗ</label>
                    <input type="number" name="max_slots" value="{{ $campaign->max_slots }}" class="w-full rounded-lg border px-3 py-2 text-sm" placeholder="Không giới hạn">
                </div>
            </div>
            <div>
                <label class="mb-1 block text-[11px] font-semibold text-slate-500">Mô tả ngắn</label>
                <textarea name="description" rows="2" class="w-full rounded-lg border px-3 py-2 text-sm" placeholder="Mô tả ngắn (không bắt buộc)">{{ $campaign->description }}</textarea>
            </div>
            <details class="rounded-lg border border-slate-200 bg-slate-50/70 px-3 py-2">
                <summary class="cursor-pointer text-xs font-semibold text-indigo-700">Cấu hình đường dẫn, thời gian &amp; câu hỏi form</summary>
                <div class="mt-2.5 space-y-2">
                    <input name="slug" value="{{ $campaign->slug }}" required class="w-full rounded border bg-white px-3 py-2 text-sm" placeholder="Đường dẫn">
                    <select name="registration_mode" class="w-full rounded border bg-white px-3 py-2 text-sm">
                        <option value="individual" @selected(($campaign->registration_mode ?: 'individual') === 'individual')>Form đăng ký cá nhân</option>
                        <option value="household" @selected($campaign->registration_mode === 'household')>Form chủ hộ + thành viên</option>
                        <option value="custom" @selected($campaign->registration_mode === 'custom')>Thiết kế form riêng hoàn toàn</option>
                    </select>
                    <select name="form_purpose" class="w-full rounded border bg-white px-3 py-2 text-sm">
                        <option value="custom" @selected(($campaign->form_purpose ?: 'event') === 'custom')>Thiết kế riêng, không gợi ý</option>
                        @foreach(['event'=>'Tham gia sự kiện','member'=>'Tuyển thành viên','household'=>'Đăng ký theo hộ','survey'=>'Khảo sát / ý kiến','competition'=>'Thi đấu / cuộc thi','other'=>'Mục đích tùy chỉnh'] as $key=>$label)
                            <option value="{{ $key }}" @selected(($campaign->form_purpose ?: 'event') === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <button type="button" class="apply-preset rounded border border-indigo-200 bg-white px-3 py-2 text-xs text-indigo-700">Áp dụng gợi ý cho form</button>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="start_at" value="{{ $campaign->start_at?->format('d/m/Y H:i') }}" inputmode="numeric" placeholder="dd/mm/yyyy HH:mm" class="quick-datetime rounded border bg-white px-3 py-2 text-sm">
                        <input type="text" name="end_at" value="{{ $campaign->end_at?->format('d/m/Y H:i') }}" inputmode="numeric" placeholder="dd/mm/yyyy HH:mm" class="quick-datetime rounded border bg-white px-3 py-2 text-sm">
                    </div>
                    <div class="grid grid-cols-2 gap-2 text-xs">
                        <div>
                            <div class="mb-1 font-semibold text-slate-500">Gợi ý bắt đầu</div>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" class="quick-date rounded border bg-white px-2 py-1" data-target="start_at" data-days="0" data-time="08:00">Hôm nay</button>
                                <button type="button" class="quick-date rounded border bg-white px-2 py-1" data-target="start_at" data-days="1" data-time="08:00">Ngày mai</button>
                                <button type="button" class="quick-date rounded border bg-white px-2 py-1" data-target="start_at" data-days="7" data-time="08:00">+1 tuần</button>
                            </div>
                        </div>
                        <div>
                            <div class="mb-1 font-semibold text-slate-500">Gợi ý kết thúc</div>
                            <div class="flex flex-wrap gap-1">
                                <button type="button" class="quick-date rounded border bg-white px-2 py-1" data-target="end_at" data-days="0" data-time="23:59">Hôm nay</button>
                                <button type="button" class="quick-date rounded border bg-white px-2 py-1" data-target="end_at" data-days="1" data-time="23:59">Ngày mai</button>
                                <button type="button" class="quick-date rounded border bg-white px-2 py-1" data-target="end_at" data-days="7" data-time="23:59">+1 tuần</button>
                            </div>
                        </div>
                    </div>
                    <div class="form-builder" data-prefix="edit-{{ $campaign->id }}">
                        <div class="mb-2 text-sm font-semibold text-slate-700">Mẫu form đăng ký</div>
                        <input type="hidden" name="form_schema" value="{{ json_encode($campaign->formFields(), JSON_UNESCAPED_UNICODE) }}">
                        <div class="field-rows space-y-2"></div>
                        <button type="button" class="add-field mt-2 rounded border bg-white px-3 py-2 text-sm text-indigo-700">+ Thêm trường</button>
                    </div>
                    <div class="member-fields-builder rounded-lg border bg-white p-3">
                        <div class="mb-2 text-sm font-semibold text-slate-700">Trường của từng thành viên</div>
                        <input type="hidden" name="member_fields" value="{{ json_encode($campaign->memberFields(), JSON_UNESCAPED_UNICODE) }}">
                        <div class="member-field-rows space-y-2"></div>
                        <button type="button" class="add-member-field mt-2 rounded border px-3 py-2 text-sm text-indigo-700">+ Thêm trường thành viên</button>
                    </div>
                </div>
            </details>
            <button class="w-full rounded-lg bg-indigo-600 px-3 py-2 text-sm font-semibold text-white hover:bg-indigo-700">Lưu thay đổi</button>
        </form>
        <form method="POST" action="{{ route('admin.campaigns.duplicate', $campaign) }}" class="mt-2">
            @csrf
            <button class="w-full rounded border border-indigo-200 px-3 py-2 text-sm text-indigo-700">Nhân bản chiến dịch</button>
        </form>
        <form method="POST" action="{{ route('admin.campaigns.destroy',$campaign) }}" class="mt-2" onsubmit="return confirm('Chuyển chiến dịch vào thùng rác?')">
            @csrf @method('DELETE')
            <button class="w-full rounded border border-red-200 px-3 py-2 text-sm text-red-600">Chuyển vào thùng rác</button>
        </form>
        </details>
    </div>
    </div>
</article>
@empty
<div class="col-span-full rounded-2xl border border-dashed bg-white p-12 text-center text-slate-500">Chưa có chiến dịch nào.</div>
@endforelse
</div>
<div class="mt-6">{{ $campaigns->links() }}</div>
<dialog id="createCampaign" class="w-full max-w-2xl rounded-2xl p-0">
    <form method="POST" action="{{ route('admin.campaigns.store') }}" class="p-6">
        @csrf
        <div class="flex items-center justify-between">
            <div>
                <h2 class="text-xl font-bold">Tạo chiến dịch mới</h2>
                <p class="text-xs text-slate-500">Hoàn thành 3 bước ngắn bên dưới là bạn có thể gửi link nhận đăng ký ngay.</p>
            </div>
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg px-2 py-1 hover:bg-slate-100">✕</button>
        </div>
        <div class="mt-5 space-y-5">
            <section class="rounded-xl border border-slate-200 p-4 space-y-3">
                <h3 class="text-sm font-bold text-indigo-700">Bước 1 · Thông tin cơ bản</h3>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tên chiến dịch *</label>
                    <input name="title" required placeholder="Ví dụ: Hội thảo Chào mừng 2026" class="w-full rounded-lg border px-4 py-2.5 text-sm">
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Mục đích đăng ký</label>
                        <select name="form_purpose" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                            <option value="event">Tham gia sự kiện</option>
                            <option value="member">Tuyển thành viên</option>
                            <option value="household">Đăng ký theo hộ gia đình</option>
                            <option value="survey">Khảo sát / lấy ý kiến</option>
                            <option value="competition">Thi đấu / cuộc thi</option>
                            <option value="custom">Tự thiết kế hoàn toàn</option>
                            <option value="other">Mục đích khác</option>
                        </select>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Trạng thái</label>
                        <select name="status" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                            <option value="open">Mở đăng ký ngay</option>
                            <option value="draft">Lưu nháp (chưa mở)</option>
                            <option value="closed">Đã đóng</option>
                        </select>
                    </div>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Mô tả ngắn (không bắt buộc)</label>
                    <textarea name="description" rows="2" placeholder="Giới thiệu ngắn gọn để người tham gia nắm thông tin..." class="w-full rounded-lg border px-4 py-2 text-sm"></textarea>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 p-4 space-y-3">
                <h3 class="text-sm font-bold text-indigo-700">Bước 2 · Thời gian &amp; giới hạn số lượng (tùy chọn)</h3>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Giới hạn số lượng đăng ký</label>
                    <input type="number" min="1" name="max_slots" placeholder="Bỏ trống nếu không giới hạn" class="w-full rounded-lg border px-4 py-2.5 text-sm">
                </div>
                <div class="grid gap-3 md:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Bắt đầu</label>
                        <input type="text" name="start_at" inputmode="numeric" placeholder="dd/mm/yyyy HH:mm" class="quick-datetime w-full rounded-lg border px-3 py-2 text-sm">
                        <div class="mt-1.5 flex flex-wrap gap-1.5 text-xs">
                            <button type="button" class="quick-date rounded border bg-slate-50 px-2 py-1 hover:bg-slate-100" data-target="start_at" data-days="0" data-time="08:00">Hôm nay</button>
                            <button type="button" class="quick-date rounded border bg-slate-50 px-2 py-1 hover:bg-slate-100" data-target="start_at" data-days="1" data-time="08:00">Ngày mai</button>
                            <button type="button" class="quick-date rounded border bg-slate-50 px-2 py-1 hover:bg-slate-100" data-target="start_at" data-days="7" data-time="08:00">+1 tuần</button>
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Kết thúc</label>
                        <input type="text" name="end_at" inputmode="numeric" placeholder="dd/mm/yyyy HH:mm" class="quick-datetime w-full rounded-lg border px-3 py-2 text-sm">
                        <div class="mt-1.5 flex flex-wrap gap-1.5 text-xs">
                            <button type="button" class="quick-date rounded border bg-slate-50 px-2 py-1 hover:bg-slate-100" data-target="end_at" data-days="0" data-time="23:59">Hôm nay</button>
                            <button type="button" class="quick-date rounded border bg-slate-50 px-2 py-1 hover:bg-slate-100" data-target="end_at" data-days="1" data-time="23:59">Ngày mai</button>
                            <button type="button" class="quick-date rounded border bg-slate-50 px-2 py-1 hover:bg-slate-100" data-target="end_at" data-days="7" data-time="23:59">+1 tuần</button>
                        </div>
                    </div>
                </div>
            </section>

            <section class="rounded-xl border border-slate-200 p-4 space-y-3">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-sm font-bold text-indigo-700">Bước 3 · Các câu hỏi trong form đăng ký</h3>
                    <span class="text-xs text-slate-500">Tự gợi ý khi bạn đổi mục đích ở Bước 1</span>
                </div>
                <div class="form-builder" data-prefix="create">
                    <input type="hidden" name="form_schema" value="">
                    <div class="field-rows space-y-2"></div>
                    <button type="button" class="add-field mt-2 rounded-lg border border-indigo-200 bg-indigo-50 px-3 py-2 text-sm font-semibold text-indigo-700 hover:bg-indigo-100">+ Thêm câu hỏi</button>
                </div>
                <div class="member-fields-builder rounded-lg border bg-slate-50/50 p-3">
                    <div class="mb-2 text-sm font-semibold text-slate-700">Thông tin của từng thành viên (hộ gia đình / đội thi)</div>
                    <input type="hidden" name="member_fields" value="">
                    <div class="member-field-rows space-y-2"></div>
                    <button type="button" class="add-member-field mt-2 rounded border bg-white px-3 py-2 text-xs font-semibold text-indigo-700">+ Thêm trường thành viên</button>
                </div>
            </section>

            <details class="rounded-xl border border-slate-200 px-4 py-2.5 text-sm">
                <summary class="cursor-pointer font-semibold text-slate-600">Tùy chọn nâng cao (không bắt buộc)</summary>
                <div class="mt-3 space-y-3 pb-1">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Đường dẫn (tự tạo từ tên chiến dịch nếu để trống)</label>
                        <input name="slug" placeholder="vi-du-hoi-thao-2026" class="w-full rounded-lg border px-3 py-2 text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Chế độ form</label>
                        <select name="registration_mode" class="w-full rounded-lg border px-3 py-2 text-sm">
                            <option value="individual">Form đăng ký cá nhân</option>
                            <option value="household">Form chủ hộ + thành viên</option>
                            <option value="custom">Thiết kế form riêng hoàn toàn</option>
                        </select>
                    </div>
                    <button type="button" class="apply-preset rounded-lg border border-indigo-200 px-3 py-2 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Áp dụng lại bộ câu hỏi gợi ý</button>
                </div>
            </details>
        </div>
        <button class="mt-5 w-full rounded-xl bg-indigo-600 py-3 font-bold text-white hover:bg-indigo-700">Tạo chiến dịch</button>
    </form>
</dialog>
<dialog id="campaignQrModal" class="w-full max-w-md rounded-2xl p-0">
    <div class="p-6 text-center">
        <div class="flex items-center justify-between">
            <h2 id="qrModalTitle" class="text-lg font-bold">Chia sẻ chiến dịch</h2>
            <button type="button" onclick="this.closest('dialog').close()" class="rounded-lg px-2 py-1 hover:bg-slate-100">✕</button>
        </div>
        <p class="mt-1 text-left text-xs text-slate-500">Gửi đường dẫn hoặc mã QR bên dưới cho người tham gia đăng ký.</p>
        <div class="mx-auto mt-4 w-fit rounded-xl border bg-white p-3">
            <img id="qrModalImage" src="" alt="Mã QR đăng ký" class="h-56 w-56">
        </div>
        <p id="qrModalUrl" class="mt-3 break-all rounded-lg bg-slate-50 px-3 py-2 text-xs text-slate-600"></p>
        <div class="mt-5 grid grid-cols-3 gap-2">
            <button type="button" id="qrModalCopy" class="rounded-xl border border-indigo-200 px-3 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-50">Chép link</button>
            <a id="qrModalOpen" href="" target="_blank" rel="noopener" class="rounded-xl border border-slate-300 px-3 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50">Mở form</a>
            <a id="qrModalDownload" href="" class="rounded-xl bg-indigo-600 px-3 py-2.5 text-sm font-semibold text-white hover:bg-indigo-700">Tải mã QR</a>
        </div>
    </div>
</dialog>
@pushOnce('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const copyText = async (text, button) => {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            const temp = document.createElement('input');
            temp.value = text;
            document.body.appendChild(temp);
            temp.select();
            document.execCommand('copy');
            temp.remove();
        }
        if (button) {
            const original = button.textContent;
            button.textContent = 'Đã chép!';
            setTimeout(() => { button.textContent = original; }, 1500);
        }
    };
    document.querySelectorAll('.copy-campaign-link').forEach((button) => {
        button.addEventListener('click', () => copyText(button.dataset.copyUrl || '', button));
    });
    const qrModal = document.getElementById('campaignQrModal');
    if (qrModal) {
        const titleEl = document.getElementById('qrModalTitle');
        const imgEl = document.getElementById('qrModalImage');
        const urlEl = document.getElementById('qrModalUrl');
        const openEl = document.getElementById('qrModalOpen');
        const dlEl = document.getElementById('qrModalDownload');
        const copyEl = document.getElementById('qrModalCopy');
        let currentUrl = '';
        document.querySelectorAll('.open-campaign-qr').forEach((button) => {
            button.addEventListener('click', () => {
                currentUrl = button.dataset.url || '';
                titleEl.textContent = button.dataset.title || 'Chia sẻ chiến dịch';
                imgEl.src = button.dataset.qr || '';
                urlEl.textContent = currentUrl;
                if (openEl) openEl.href = currentUrl;
                dlEl.href = button.dataset.download || '';
                qrModal.showModal();
            });
        });
        copyEl?.addEventListener('click', () => copyText(currentUrl, copyEl));
    }

    document.querySelectorAll('.quick-date').forEach((button) => {
        button.addEventListener('click', () => {
            const form = button.closest('form');
            if (!form) return;
            const date = new Date();
            date.setDate(date.getDate() + Number(button.dataset.days || 0));
            const day = String(date.getDate()).padStart(2, '0');
            const month = String(date.getMonth() + 1).padStart(2, '0');
            const value = `${day}/${month}/${date.getFullYear()} ${button.dataset.time || '08:00'}`;
            const target = button.dataset.target;
            const input = target ? form.elements[target] : null;
            if (input) input.value = value;
        });
    });
    document.querySelectorAll('.quick-datetime').forEach((input) => {
        input.addEventListener('blur', () => {
            const raw = input.value.trim();
            if (!raw) return;
            const digits = raw.replace(/\D/g, '');
            let day;
            let month;
            let year;
            let hour = '08';
            let minute = '00';
            if (digits.length >= 8) {
                day = digits.slice(0, 2);
                month = digits.slice(2, 4);
                year = digits.slice(4, 8);
            }
            if (digits.length >= 12) {
                hour = digits.slice(8, 10);
                minute = digits.slice(10, 12);
            }
            if (day && month && year) {
                input.value = `${day}/${month}/${year} ${hour}:${minute}`;
            }
        });
    });

    const slugifyKey = (text) => String(text || '')
        .normalize('NFD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/đ/g, 'd')
        .replace(/Đ/g, 'D')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '_')
        .replace(/^_+|_+$/g, '');

    const types = [
        ['text','Văn bản'], ['textarea','Nội dung dài'], ['email','Email'], ['tel','Số điện thoại'],
        ['number','Số'], ['date','Ngày'], ['time','Giờ'], ['select','Danh sách'], ['radio','Chọn một'],
        ['checkbox','Checkbox'], ['file','Tệp đính kèm'], ['rating','Đánh giá 1-5 sao'], ['likert','Ma trận Likert']
    ];
    const defaultFields = [
        {key:'full_name',label:'Họ và tên',type:'text',required:true,options:[]},
        {key:'phone',label:'Số điện thoại',type:'tel',required:true,options:[]},
        {key:'email',label:'Email',type:'email',required:false,options:[]},
        {key:'note',label:'Ghi chú',type:'textarea',required:false,options:[]}
    ];
    const defaultMemberFields = [
        {key:'full_name',label:'Họ và tên',type:'text',required:true,options:[]},
        {key:'relation',label:'Quan hệ với chủ hộ',type:'text',required:true,options:[]},
        {key:'birth_date',label:'Ngày sinh',type:'date',required:false,options:[]},
        {key:'phone',label:'Số điện thoại',type:'tel',required:false,options:[]}
    ];
    const purposePresets = {
        custom: [
            {key:'full_name',label:'Họ và tên',type:'text',required:true,options:[]},
            {key:'phone_or_email',label:'Số điện thoại / Email',type:'text',required:true,options:[]}
        ],
        event: [
            {key:'full_name',label:'Họ và tên',type:'text',required:true,options:[]},
            {key:'phone',label:'Số điện thoại',type:'tel',required:true,options:[]},
            {key:'email',label:'Email',type:'email',required:true,options:[]},
            {key:'organization',label:'Đơn vị / Công ty / Trường lớp',type:'text',required:false,options:[]},
            {key:'companions',label:'Số lượng người đi kèm',type:'number',required:false,options:[]},
            {key:'session',label:'Khung giờ / Ca tham gia',type:'select',required:true,options:['Sáng','Chiều','Cả ngày']},
            {key:'meal',label:'Nhu cầu ăn uống',type:'radio',required:false,options:['Ăn thường','Ăn chay','Dị ứng']},
            {key:'transport',label:'Phương tiện di chuyển',type:'radio',required:false,options:['Tự túc','Xe đưa đón']}
        ],
        member: [
            {key:'portrait',label:'Ảnh chân dung',type:'file',required:false,options:[]},
            {key:'full_name',label:'Họ và tên',type:'text',required:true,options:[]},
            {key:'birth_date',label:'Ngày tháng năm sinh',type:'date',required:true,options:[]},
            {key:'gender',label:'Giới tính',type:'radio',required:false,options:['Nam','Nữ','Khác']},
            {key:'phone',label:'Số điện thoại',type:'tel',required:true,options:[]},
            {key:'email',label:'Email',type:'email',required:true,options:[]},
            {key:'address',label:'Địa chỉ hiện tại / Khu vực',type:'text',required:false,options:[]},
            {key:'department',label:'Ban / Bộ phận mong muốn tham gia',type:'select',required:true,options:['Truyền thông','Sự kiện','Kỹ thuật','Hậu cần']},
            {key:'skills',label:'Kỹ năng / Kinh nghiệm nổi bật',type:'textarea',required:false,options:[]},
            {key:'rules_commitment',label:'Cam kết tham gia nội quy',type:'checkbox',required:true,options:[]}
        ],
        household: [
            {key:'full_name',label:'Tên chủ hộ',type:'text',required:true,options:[]},
            {key:'identity_code',label:'Số CCCD / Mã định danh chủ hộ',type:'text',required:false,options:[]},
            {key:'phone',label:'Số điện thoại chủ hộ',type:'tel',required:true,options:[]},
            {key:'address',label:'Địa chỉ / Số nhà / Số phòng - Tầng',type:'text',required:true,options:[]},
            {key:'household_size',label:'Tổng số nhân khẩu trong hộ',type:'number',required:true,options:[]},
            {key:'residence_status',label:'Tình trạng cư trú',type:'radio',required:true,options:['Thường trú','Tạm trú']},
            {key:'note',label:'Ghi chú',type:'textarea',required:false,options:[]}
        ],
        survey: [
            {key:'respondent',label:'Thông tin người trả lời',type:'text',required:false,options:[]},
            {key:'age_group',label:'Nhóm đối tượng / Độ tuổi',type:'select',required:false,options:['Dưới 18','18-24','25-34','35-44','45-54','Trên 55']},
            {key:'satisfaction',label:'Mức độ hài lòng chung',type:'rating',required:true,options:['1','2','3','4','5']},
            {key:'criteria',label:'Đánh giá chi tiết từng tiêu chí',type:'likert',required:true,options:['Chất lượng dịch vụ','Thái độ phục vụ','Giá trị mang lại']},
            {key:'liked',label:'Điểm thích nhất / Cần cải thiện',type:'checkbox',required:false,options:['Điểm thích nhất','Cần cải thiện']},
            {key:'phone',label:'Số điện thoại',type:'tel',required:false,options:[]},
            {key:'feedback',label:'Ý kiến / góp ý',type:'textarea',required:true,options:[]}
        ],
        competition: [
            {key:'registration_type',label:'Hình thức đăng ký',type:'radio',required:true,options:['Cá nhân','Đồng đội']},
            {key:'team_name',label:'Tên đội / Nhóm',type:'text',required:false,options:[]},
            {key:'full_name',label:'Họ và tên',type:'text',required:true,options:[]},
            {key:'phone',label:'Số điện thoại',type:'tel',required:true,options:[]},
            {key:'category',label:'Hạng mục / Nội dung thi đấu',type:'select',required:true,options:['Đơn nam','Đơn nữ','Đôi nam nữ','Bảng A','Bảng B']},
            {key:'uniform_size',label:'Size áo đồng phục',type:'select',required:false,options:['S','M','L','XL','XXL']},
            {key:'health_commitment',label:'Xác nhận sức khỏe & tuân thủ điều lệ',type:'checkbox',required:true,options:[]}
        ],
        other: [
            {key:'full_name',label:'Họ và tên',type:'text',required:false,options:[]},
            {key:'phone',label:'Số điện thoại',type:'tel',required:false,options:[]},
            {key:'note',label:'Ghi chú',type:'textarea',required:false,options:[]}
        ]
    };

    document.querySelectorAll('.form-builder').forEach((builder) => {
        if (builder.dataset.initialized === 'true') return;
        builder.dataset.initialized = 'true';
        const hidden = builder.querySelector('[name="form_schema"]');
        let fields = hidden.value ? JSON.parse(hidden.value) : defaultFields;
        const rows = builder.querySelector('.field-rows');

        const sync = () => {
            const data = [];
            rows.querySelectorAll('.field-row').forEach((row) => {
                data.push({
                    key: row.querySelector('.field-key').value.trim(),
                    label: row.querySelector('.field-label').value.trim(),
                    type: row.querySelector('.field-type').value,
                    required: row.querySelector('.field-required').checked,
                    options: row.querySelector('.field-options').value
                        .split('\n').map(value => value.trim()).filter(Boolean)
                });
            });
            hidden.value = JSON.stringify(data);
        };

        const addRow = (field = {key:'',label:'',type:'text',required:false,options:[]}) => {
            const core = ['full_name','phone'].includes(field.key);
            const row = document.createElement('div');
            row.className = 'field-row rounded-lg border bg-slate-50 p-3';
            row.innerHTML = `
                <div class="grid gap-2 md:grid-cols-2">
                    <input class="field-label w-full min-w-0 rounded border bg-white px-3 py-2 text-sm font-medium" placeholder="Tên câu hỏi (vd: Đơn vị công tác)" value="${field.label.replace(/"/g,'&quot;')}">
                    <input class="field-key w-full min-w-0 rounded border bg-slate-100 px-3 py-2 text-xs text-slate-500" placeholder="Mã tự động" value="${field.key}" ${core ? 'readonly' : ''} data-auto-key="${field.key ? 'false' : 'true'}">
                </div>
                <div class="mt-2 grid gap-2 md:grid-cols-3">
                    <select class="field-type w-full min-w-0 rounded border px-3 py-2 text-sm">${types.map(([value,label]) => `<option value="${value}" ${field.type === value ? 'selected' : ''}>${label}</option>`).join('')}</select>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="field-required" ${field.required ? 'checked' : ''}> Bắt buộc</label>
                    <div class="flex items-center justify-end gap-1.5">
                        <button type="button" class="move-up rounded border bg-white px-2 py-1 text-xs" title="Di chuyển lên">↑</button>
                        <button type="button" class="move-down rounded border bg-white px-2 py-1 text-xs" title="Di chuyển xuống">↓</button>
                        ${core ? '' : '<button type="button" class="remove-field ml-1 text-xs text-red-600">Xóa</button>'}
                    </div>
                </div>
                <textarea class="field-options mt-2 hidden w-full rounded border px-3 py-2 text-sm" placeholder="Mỗi lựa chọn trên một dòng">${(field.options || []).join('\n')}</textarea>`;
            const labelInput = row.querySelector('.field-label');
            const keyInput = row.querySelector('.field-key');
            const type = row.querySelector('.field-type');
            const options = row.querySelector('.field-options');
            const toggleOptions = () => options.classList.toggle('hidden', !['select','radio','likert','checkbox'].includes(type.value));
            type.addEventListener('change', toggleOptions);
            toggleOptions();
            if (!core) {
                labelInput.addEventListener('input', () => {
                    if (keyInput.dataset.autoKey !== 'false') {
                        keyInput.value = slugifyKey(labelInput.value);
                    }
                    sync();
                });
                keyInput.addEventListener('input', () => {
                    keyInput.dataset.autoKey = keyInput.value.trim() === '' ? 'true' : 'false';
                });
            }
            row.querySelector('.move-up')?.addEventListener('click', () => {
                if (row.previousElementSibling) {
                    rows.insertBefore(row, row.previousElementSibling);
                    sync();
                }
            });
            row.querySelector('.move-down')?.addEventListener('click', () => {
                if (row.nextElementSibling) {
                    rows.insertBefore(row.nextElementSibling, row);
                    sync();
                }
            });
            row.querySelectorAll('input,select,textarea').forEach(input => input.addEventListener('change', sync));
            const remove = row.querySelector('.remove-field');
            if (remove) remove.addEventListener('click', () => { row.remove(); sync(); });
            rows.appendChild(row);
        };

        fields.forEach(addRow);
        builder.querySelector('.add-field').addEventListener('click', () => { addRow(); sync(); });
        builder.closest('form').addEventListener('submit', sync);
        const loadPresetFields = () => {
            const purpose = builder.closest('form').elements.form_purpose?.value || 'custom';
            rows.replaceChildren();
            (purposePresets[purpose] || []).forEach(addRow);
            sync();
        };
        const applyPreset = builder.closest('form').querySelector('.apply-preset');
        if (applyPreset) {
            applyPreset.addEventListener('click', loadPresetFields);
        }
        if (builder.dataset.prefix === 'create') {
            const createForm = builder.closest('form');
            const purposeEl = createForm.elements.form_purpose;
            const modeEl = createForm.elements.registration_mode;
            if (purposeEl) {
                purposeEl.addEventListener('change', () => {
                    if (modeEl) {
                        modeEl.value = purposeEl.value === 'household'
                            ? 'household'
                            : (purposeEl.value === 'custom' ? 'custom' : 'individual');
                        modeEl.dispatchEvent(new Event('change'));
                    }
                    loadPresetFields();
                });
            }
        }
    });

    document.querySelectorAll('form').forEach((form) => {
        const mode = form.elements.registration_mode;
        const purpose = form.elements.form_purpose;
        const members = form.querySelector('.member-fields-builder');
        if (!mode || !members) return;
        const updateMemberVisibility = (isInitialLoad = false) => {
            const shouldShowMembers = mode.value === 'household' || (purpose && purpose.value === 'competition');
            members.classList.toggle('hidden', !shouldShowMembers);
            if (!isInitialLoad && mode.value === 'custom') {
                const builder = form.querySelector('.form-builder');
                if (builder && builder.dataset.prefix === 'create') {
                    builder.querySelector('.field-rows')?.replaceChildren();
                    const hidden = builder.querySelector('[name="form_schema"]');
                    if (hidden) hidden.value = '[]';
                }
            }
        };
        mode.addEventListener('change', () => updateMemberVisibility(false));
        if (purpose) {
            purpose.addEventListener('change', () => updateMemberVisibility(false));
        }
        updateMemberVisibility(true);
    });

    document.querySelectorAll('.member-fields-builder').forEach((builder) => {
        if (builder.dataset.initialized === 'true') return;
        builder.dataset.initialized = 'true';
        const hidden = builder.querySelector('[name="member_fields"]');
        let fields = hidden.value ? JSON.parse(hidden.value) : defaultMemberFields;
        const rows = builder.querySelector('.member-field-rows');

        const sync = () => {
            const data = [];
            rows.querySelectorAll('.member-field-row').forEach((row) => {
                data.push({
                    key: row.querySelector('.member-field-key').value.trim(),
                    label: row.querySelector('.member-field-label').value.trim(),
                    type: row.querySelector('.member-field-type').value,
                    required: row.querySelector('.member-field-required').checked,
                    options: row.querySelector('.member-field-options').value
                        .split('\n').map(value => value.trim()).filter(Boolean)
                });
            });
            hidden.value = JSON.stringify(data);
        };

        const addRow = (field = {key:'',label:'',type:'text',required:false,options:[]}) => {
            const row = document.createElement('div');
            row.className = 'member-field-row rounded-lg border bg-slate-50 p-3';
            row.innerHTML = `
                <div class="grid gap-2 md:grid-cols-2">
                    <input class="member-field-label w-full min-w-0 rounded border px-3 py-2 text-sm" placeholder="Tên trường" value="${field.label.replace(/"/g,'&quot;')}">
                    <input class="member-field-key w-full min-w-0 rounded border px-3 py-2 text-sm" placeholder="Mã trường" value="${field.key}" data-auto-key="${field.key ? 'false' : 'true'}">
                </div>
                <div class="mt-2 grid gap-2 md:grid-cols-3">
                    <select class="member-field-type w-full min-w-0 rounded border px-3 py-2 text-sm">${types.map(([value,label]) => `<option value="${value}" ${field.type === value ? 'selected' : ''}>${label}</option>`).join('')}</select>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" class="member-field-required" ${field.required ? 'checked' : ''}> Bắt buộc</label>
                    <div class="flex items-center justify-end gap-1.5">
                        <button type="button" class="move-up rounded border bg-white px-2 py-1 text-xs" title="Di chuyển lên">↑</button>
                        <button type="button" class="move-down rounded border bg-white px-2 py-1 text-xs" title="Di chuyển xuống">↓</button>
                        <button type="button" class="remove-member-field ml-1 text-xs text-red-600">Xóa</button>
                    </div>
                </div>
                <textarea class="member-field-options mt-2 hidden w-full rounded border px-3 py-2 text-sm" placeholder="Mỗi lựa chọn trên một dòng">${(field.options || []).join('\n')}</textarea>`;
            const labelInput = row.querySelector('.member-field-label');
            const keyInput = row.querySelector('.member-field-key');
            const type = row.querySelector('.member-field-type');
            const options = row.querySelector('.member-field-options');
            const toggleOptions = () => options.classList.toggle('hidden', !['select','radio','likert','checkbox'].includes(type.value));
            type.addEventListener('change', toggleOptions);
            toggleOptions();
            labelInput.addEventListener('input', () => {
                if (keyInput.dataset.autoKey !== 'false') {
                    keyInput.value = slugifyKey(labelInput.value);
                }
                sync();
            });
            keyInput.addEventListener('input', () => {
                keyInput.dataset.autoKey = keyInput.value.trim() === '' ? 'true' : 'false';
            });
            row.querySelector('.move-up')?.addEventListener('click', () => {
                if (row.previousElementSibling) {
                    rows.insertBefore(row, row.previousElementSibling);
                    sync();
                }
            });
            row.querySelector('.move-down')?.addEventListener('click', () => {
                if (row.nextElementSibling) {
                    rows.insertBefore(row.nextElementSibling, row);
                    sync();
                }
            });
            row.querySelectorAll('input,select,textarea').forEach(input => input.addEventListener('change', sync));
            row.querySelector('.remove-member-field').addEventListener('click', () => { row.remove(); sync(); });
            rows.appendChild(row);
        };

        fields.forEach(addRow);
        builder.querySelector('.add-member-field').addEventListener('click', () => { addRow(); sync(); });
        builder.closest('form').addEventListener('submit', sync);
    });
});
</script>
@endPushOnce
@endsection
