@extends('layouts.admin')
@section('title', 'Cài đặt Gmail & Email')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Hệ thống gửi thư</p>
        <h1 class="text-2xl font-bold sm:text-3xl">Cài đặt Gmail &amp; Email thông báo</h1>
    </div>
    <button type="button" id="fillGmailPreset" class="w-full rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2.5 text-sm font-semibold text-indigo-700 hover:bg-indigo-100 sm:w-auto">
        Điền nhanh cấu hình Gmail chuẩn
    </button>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<details class="mb-6 rounded-2xl border border-slate-200 bg-white px-4 py-3 text-sm shadow-sm">
    <summary class="cursor-pointer font-semibold text-slate-700">Hướng dẫn 3 bước kết nối Gmail cá nhân / cơ quan (không cần mở VS Code)</summary>
    <ol class="mt-3 list-decimal space-y-1.5 pl-5 text-slate-600">
        <li>Bật <b>Xác minh 2 bước (2-Step Verification)</b> trong mục Bảo mật của tài khoản Google.</li>
        <li>Truy cập <a href="https://myaccount.google.com/apppasswords" target="_blank" rel="noopener" class="font-semibold text-indigo-600 underline">Mật khẩu ứng dụng Google (App Passwords) ↗</a>, đặt tên bất kỳ (ví dụ: <i>Web Dang Ky</i>) rồi bấm <b>Tạo</b> để lấy chuỗi 16 ký tự. <i>(Lưu ý: không dùng mật khẩu đăng nhập Gmail thông thường vì Google sẽ chặn với lỗi 535).</i></li>
        <li>Chọn chế độ gửi <b>Gửi thật qua Gmail / SMTP</b>, bấm <b>Điền nhanh cấu hình Gmail chuẩn</b>, nhập Gmail + 16 ký tự vừa tạo rồi bấm <b>Lưu cài đặt Gmail &amp; Nội dung Email</b> trước khi bấm <b>Gửi thử ngay</b>.</li>
    </ol>
</details>

<div class="grid gap-6 xl:grid-cols-12">
    <form method="POST" action="{{ route('admin.mail-settings.update') }}" class="space-y-6 xl:col-span-7">
        @csrf
        @method('PATCH')

        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold">1. Kết nối Gmail / Máy chủ gửi thư</h2>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-semibold text-slate-600">
                    Hiện tại: {{ $settings['mail_mailer'] === 'smtp' ? 'SMTP / Gmail' : 'Log thử nghiệm' }}
                </span>
            </div>

            <div class="grid gap-4 sm:grid-cols-2">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Chế độ gửi email</label>
                    <select name="mail_mailer" id="mail_mailer" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-base sm:text-sm">
                        <option value="smtp" @selected(old('mail_mailer', $settings['mail_mailer']) === 'smtp')>Gửi thật qua Gmail / SMTP</option>
                        <option value="log" @selected(old('mail_mailer', $settings['mail_mailer']) === 'log')>Thử nghiệm (chỉ ghi vào file log)</option>
                    </select>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Thời điểm gửi khi khách đăng ký</label>
                    <select name="mail_send_mode" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-base sm:text-sm">
                        <option value="sync" @selected(old('mail_send_mode', $settings['mail_send_mode']) === 'sync')>Gửi ngay lập tức (khuyên dùng cho Gmail)</option>
                        <option value="queue" @selected(old('mail_send_mode', $settings['mail_send_mode']) === 'queue')>Đưa vào hàng đợi (cần chạy queue:work)</option>
                    </select>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Máy chủ SMTP</label>
                    <input type="text" name="mail_host" id="mail_host" value="{{ old('mail_host', $settings['mail_host']) }}" placeholder="smtp.gmail.com" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Cổng (Port)</label>
                        <input type="number" name="mail_port" id="mail_port" value="{{ old('mail_port', $settings['mail_port']) }}" placeholder="587" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Mã hóa</label>
                        <select name="mail_encryption" id="mail_encryption" class="w-full min-w-0 rounded-xl border bg-white px-3 py-2.5 text-base sm:text-sm">
                            <option value="tls" @selected(old('mail_encryption', $settings['mail_encryption']) === 'tls')>TLS (587)</option>
                            <option value="ssl" @selected(old('mail_encryption', $settings['mail_encryption']) === 'ssl')>SSL (465)</option>
                            <option value="" @selected(old('mail_encryption', $settings['mail_encryption']) === '')>Không mã hóa</option>
                        </select>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tài khoản Gmail / SMTP</label>
                    <input type="text" name="mail_username" id="mail_username" value="{{ old('mail_username', $settings['mail_username']) }}" placeholder="tenban@gmail.com" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">
                        Mật khẩu ứng dụng Gmail
                        @if($hasPassword)
                            <span class="font-normal text-emerald-600">(Đã lưu)</span>
                        @endif
                    </label>
                    <input type="password" name="mail_password" autocomplete="new-password" placeholder="{{ $hasPassword ? 'Để trống nếu giữ nguyên mật khẩu cũ' : 'Nhập 16 ký tự App Password' }}" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    @if($hasPassword)
                        <label class="mt-1.5 inline-flex items-center gap-1.5 text-xs text-slate-500">
                            <input type="checkbox" name="clear_mail_password" value="1"> Xóa mật khẩu đã lưu
                        </label>
                    @endif
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Email hiển thị người gửi</label>
                    <input type="email" name="mail_from_address" id="mail_from_address" value="{{ old('mail_from_address', $settings['mail_from_address']) }}" placeholder="Mặc định lấy theo Gmail ở trên" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tên người gửi hiển thị</label>
                    <input type="text" name="mail_from_name" value="{{ old('mail_from_name', $settings['mail_from_name']) }}" placeholder="Ban Tổ Chức" class="w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-4 flex flex-wrap items-center justify-between gap-2">
                <h2 class="text-lg font-bold">2. Tùy chỉnh nội dung 3 loại Gmail thông báo</h2>
                <button type="button" id="resetSubmittedTemplate" class="rounded-lg border px-3 py-1.5 text-xs font-semibold text-slate-600 hover:bg-slate-50">Khôi phục mặc định</button>
            </div>

            <div class="mb-4 flex flex-wrap gap-2 border-b pb-3 text-xs">
                <button type="button" data-mail-tab="submitted" class="mail-tab-btn rounded-lg bg-indigo-600 px-3 py-2 font-semibold text-white">1. Khi đăng ký thành công</button>
                <button type="button" data-mail-tab="status" class="mail-tab-btn rounded-lg border bg-white px-3 py-2 font-semibold text-slate-600 hover:bg-slate-50">2. Khi duyệt / từ chối</button>
                <button type="button" data-mail-tab="reminder" class="mail-tab-btn rounded-lg border bg-white px-3 py-2 font-semibold text-slate-600 hover:bg-slate-50">3. Khi gửi nhắc lịch &amp; QR</button>
            </div>

            <div class="mb-4 rounded-xl bg-indigo-50/70 p-3 text-xs text-slate-600">
                <div class="mb-1.5 font-semibold text-indigo-800">Bấm vào thẻ để chèn biến tự động vào ô đang nhập:</div>
                <div class="flex flex-wrap gap-1.5">
                    @foreach(['{full_name}' => 'Họ tên', '{reg_code}' => 'Mã đăng ký', '{campaign_title}' => 'Tên chiến dịch', '{phone}' => 'Số điện thoại', '{status}' => 'Trạng thái'] as $token => $label)
                        <button type="button" class="insert-token rounded-lg border border-indigo-200 bg-white px-2.5 py-1 font-mono text-xs text-indigo-700 hover:bg-indigo-100" data-token="{{ $token }}">
                            {{ $token }} <span class="font-sans text-slate-500">({{ $label }})</span>
                        </button>
                    @endforeach
                </div>
            </div>

            <div id="mail-panel-submitted" class="mail-tab-panel space-y-4">
                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="mail_submitted_enabled" value="1" @checked(old('mail_submitted_enabled', $settings['mail_submitted_enabled']))>
                    Tự động gửi email xác nhận ngay khi người dùng đăng ký thành công
                </label>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tiêu đề email (Subject)</label>
                    <input type="text" name="mail_submitted_subject" id="mail_submitted_subject" value="{{ old('mail_submitted_subject', $settings['mail_submitted_subject']) }}" class="token-target preview-sync w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div class="sm:col-span-2">
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Tiêu đề lớn trên banner email</label>
                        <input type="text" name="mail_submitted_header_title" id="mail_submitted_header_title" value="{{ old('mail_submitted_header_title', $settings['mail_submitted_header_title']) }}" class="token-target preview-sync w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Màu chủ đạo</label>
                        <div class="flex items-center gap-2">
                            <input type="color" id="mail_submitted_accent_picker" value="{{ old('mail_submitted_accent_color', $settings['mail_submitted_accent_color']) }}" class="h-10 w-12 cursor-pointer rounded-lg border bg-white p-1">
                            <input type="text" name="mail_submitted_accent_color" id="mail_submitted_accent_color" value="{{ old('mail_submitted_accent_color', $settings['mail_submitted_accent_color']) }}" class="preview-sync w-full min-w-0 rounded-xl border px-3 py-2.5 font-mono text-sm">
                        </div>
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Lời chào đầu thư</label>
                    <input type="text" name="mail_submitted_greeting" id="mail_submitted_greeting" value="{{ old('mail_submitted_greeting', $settings['mail_submitted_greeting']) }}" class="token-target preview-sync w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nội dung thông báo chính</label>
                    <textarea name="mail_submitted_intro" id="mail_submitted_intro" rows="3" class="token-target preview-sync w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">{{ old('mail_submitted_intro', $settings['mail_submitted_intro']) }}</textarea>
                </div>

                <div class="flex flex-wrap gap-4">
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="mail_submitted_show_lookup_button" id="mail_submitted_show_lookup_button" value="1" class="preview-sync" @checked(old('mail_submitted_show_lookup_button', $settings['mail_submitted_show_lookup_button']))>
                        Hiện nút <b>Tra cứu hồ sơ</b>
                    </label>
                    <label class="flex items-center gap-2 text-sm text-slate-700">
                        <input type="checkbox" name="mail_submitted_show_pdf_button" id="mail_submitted_show_pdf_button" value="1" class="preview-sync" @checked(old('mail_submitted_show_pdf_button', $settings['mail_submitted_show_pdf_button']))>
                        Hiện nút <b>Tải phiếu PDF</b>
                    </label>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Ghi chú chân trang</label>
                    <textarea name="mail_submitted_footer" id="mail_submitted_footer" rows="2" class="token-target preview-sync w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">{{ old('mail_submitted_footer', $settings['mail_submitted_footer']) }}</textarea>
                </div>
            </div>

            <div id="mail-panel-status" class="mail-tab-panel hidden space-y-4">
                <input type="hidden" name="mail_status_tab_present" value="1">
                <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50 px-3.5 py-2.5 text-sm font-semibold text-slate-700">
                    <input type="checkbox" name="mail_status_enabled" id="mail_status_enabled" value="1" @checked(old('mail_status_enabled', $settings['mail_status_enabled']))>
                    Tự động gửi email thông báo khi Admin bấm Duyệt hoặc Từ chối hồ sơ
                </label>

                <div class="grid gap-4 sm:grid-cols-2">
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Tiêu đề email khi ĐÃ DUYỆT</label>
                        <input type="text" name="mail_status_approved_subject" id="mail_status_approved_subject" value="{{ old('mail_status_approved_subject', $settings['mail_status_approved_subject']) }}" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Banner email khi ĐÃ DUYỆT</label>
                        <input type="text" name="mail_status_approved_header" id="mail_status_approved_header" value="{{ old('mail_status_approved_header', $settings['mail_status_approved_header']) }}" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Tiêu đề email khi TỪ CHỐI</label>
                        <input type="text" name="mail_status_rejected_subject" id="mail_status_rejected_subject" value="{{ old('mail_status_rejected_subject', $settings['mail_status_rejected_subject']) }}" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    </div>
                    <div>
                        <label class="mb-1 block text-xs font-semibold text-slate-600">Banner email khi TỪ CHỐI</label>
                        <input type="text" name="mail_status_rejected_header" id="mail_status_rejected_header" value="{{ old('mail_status_rejected_header', $settings['mail_status_rejected_header']) }}" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                    </div>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nội dung chính (khi từ chối sẽ tự chèn thêm lý do)</label>
                    <textarea name="mail_status_body" id="mail_status_body" rows="3" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">{{ old('mail_status_body', $settings['mail_status_body']) }}</textarea>
                </div>

                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Chữ ký / chân trang</label>
                    <textarea name="mail_status_footer" id="mail_status_footer" rows="2" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">{{ old('mail_status_footer', $settings['mail_status_footer']) }}</textarea>
                </div>
            </div>

            <div id="mail-panel-reminder" class="mail-tab-panel hidden space-y-4">
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tiêu đề email Nhắc lịch &amp; Vé QR</label>
                    <input type="text" name="mail_reminder_subject" id="mail_reminder_subject" value="{{ old('mail_reminder_subject', $settings['mail_reminder_subject']) }}" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Tiêu đề banner</label>
                    <input type="text" name="mail_reminder_header" id="mail_reminder_header" value="{{ old('mail_reminder_header', $settings['mail_reminder_header']) }}" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Nội dung nhắc lịch</label>
                    <textarea name="mail_reminder_body" id="mail_reminder_body" rows="3" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">{{ old('mail_reminder_body', $settings['mail_reminder_body']) }}</textarea>
                </div>
                <div>
                    <label class="mb-1 block text-xs font-semibold text-slate-600">Chữ ký / chân trang</label>
                    <textarea name="mail_reminder_footer" id="mail_reminder_footer" rows="2" class="token-target w-full min-w-0 rounded-xl border px-3 py-2.5 text-base sm:text-sm">{{ old('mail_reminder_footer', $settings['mail_reminder_footer']) }}</textarea>
                </div>
            </div>

            <button class="mt-6 w-full rounded-xl bg-indigo-600 py-3 font-bold text-white hover:bg-indigo-700">Lưu cài đặt Gmail &amp; Nội dung Email</button>
        </section>
    </form>

    <div class="space-y-6 xl:col-span-5">
        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
            <h2 class="text-lg font-bold">Kiểm tra gửi Gmail thử</h2>
            <p class="mt-1 text-xs text-slate-500">Lưu cài đặt bên trái trước, sau đó nhập email nhận để kiểm tra kết nối Gmail thực tế.</p>
            <form method="POST" action="{{ route('admin.mail-settings.test') }}" class="mt-4 flex flex-col gap-2 sm:flex-row">
                @csrf
                <input type="email" name="test_email" required value="{{ old('test_email', auth()->user()?->email) }}" placeholder="nguoinhan@gmail.com" class="w-full min-w-0 flex-1 rounded-xl border px-3 py-2.5 text-base sm:text-sm">
                <button class="w-full rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white hover:bg-slate-800 sm:w-auto">Gửi thử ngay</button>
            </form>
        </section>

        <section class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm sm:p-6">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h2 class="text-lg font-bold">Xem trước giao diện Gmail</h2>
                <span class="text-xs text-slate-500">Dữ liệu mẫu</span>
            </div>
            <div class="mb-3 rounded-xl bg-slate-50 px-3 py-2 text-xs text-slate-600">
                <b>Tiêu đề:</b> <span id="previewSubject"></span>
            </div>
            <div class="overflow-hidden rounded-xl border border-slate-200 bg-slate-100 p-3">
                <div class="mx-auto max-w-md overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div id="previewBanner" class="px-5 py-4 text-white" style="background: {{ $settings['mail_submitted_accent_color'] }};">
                        <div id="previewHeaderTitle" class="text-base font-bold"></div>
                        <div class="mt-1 text-xs opacity-90">Sự kiện Chào mừng 2026</div>
                    </div>
                    <div class="space-y-3 p-5 text-sm text-slate-700">
                        <p id="previewGreeting" class="font-bold"></p>
                        <p id="previewIntro" class="whitespace-pre-line leading-relaxed"></p>
                        <div class="rounded-lg border border-slate-200 bg-slate-50 p-3 text-center">
                            <div class="text-[11px] uppercase text-slate-500">Mã đăng ký</div>
                            <div id="previewCode" class="mt-1 text-lg font-bold tracking-wider" style="color: {{ $settings['mail_submitted_accent_color'] }};">SK2026-0001</div>
                            <div class="mt-1 text-xs text-slate-500">Trạng thái hiện tại: <b>Chờ duyệt</b></div>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <span id="previewLookupBtn" class="inline-block rounded-lg px-3.5 py-2 text-xs font-bold text-white" style="background: {{ $settings['mail_submitted_accent_color'] }};">Tra cứu hồ sơ</span>
                            <span id="previewPdfBtn" class="inline-block rounded-lg bg-slate-900 px-3.5 py-2 text-xs font-bold text-white">Tải phiếu PDF</span>
                        </div>
                        <p id="previewFooter" class="whitespace-pre-line text-xs text-slate-500"></p>
                    </div>
                </div>
            </div>
        </section>
    </div>
</div>
@endsection

@pushOnce('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const defaults = @json($submittedDefaults);
    const sampleData = {
        '{full_name}': 'Nguyễn Văn An',
        '{reg_code}': 'SK2026-0001',
        '{campaign_title}': 'Sự kiện Chào mừng 2026',
        '{phone}': '0901234567',
        '{status}': 'Chờ duyệt',
    };

    const replaceTokens = (text) => {
        let out = String(text || '');
        Object.entries(sampleData).forEach(([token, val]) => {
            out = out.split(token).join(val);
        });
        return out;
    };

    let activeField = document.getElementById('mail_submitted_intro');
    document.querySelectorAll('.token-target').forEach((el) => {
        el.addEventListener('focus', () => { activeField = el; });
    });

    document.querySelectorAll('.mail-tab-btn').forEach((btn) => {
        btn.addEventListener('click', () => {
            const tab = btn.dataset.mailTab;
            document.querySelectorAll('.mail-tab-btn').forEach((other) => {
                const active = other === btn;
                other.classList.toggle('bg-indigo-600', active);
                other.classList.toggle('text-white', active);
                other.classList.toggle('bg-white', !active);
                other.classList.toggle('text-slate-600', !active);
                other.classList.toggle('border', !active);
            });
            document.querySelectorAll('.mail-tab-panel').forEach((panel) => {
                panel.classList.toggle('hidden', panel.id !== `mail-panel-${tab}`);
            });
            const firstInput = document.querySelector(`#mail-panel-${tab} .token-target`);
            if (firstInput) activeField = firstInput;
        });
    });

    document.querySelectorAll('.insert-token').forEach((btn) => {
        btn.addEventListener('click', () => {
            if (!activeField) return;
            const token = btn.dataset.token || '';
            const start = activeField.selectionStart ?? activeField.value.length;
            const end = activeField.selectionEnd ?? activeField.value.length;
            activeField.value = activeField.value.slice(0, start) + token + activeField.value.slice(end);
            activeField.focus();
            activeField.setSelectionRange(start + token.length, start + token.length);
            updatePreview();
        });
    });

    const accentInput = document.getElementById('mail_submitted_accent_color');
    const accentPicker = document.getElementById('mail_submitted_accent_picker');
    accentPicker?.addEventListener('input', () => {
        accentInput.value = accentPicker.value;
        updatePreview();
    });
    accentInput?.addEventListener('input', () => {
        if (/^#[0-9a-fA-F]{6}$/.test(accentInput.value)) {
            accentPicker.value = accentInput.value;
        }
        updatePreview();
    });

    document.getElementById('fillGmailPreset')?.addEventListener('click', () => {
        document.getElementById('mail_mailer').value = 'smtp';
        document.getElementById('mail_host').value = 'smtp.gmail.com';
        document.getElementById('mail_port').value = '587';
        document.getElementById('mail_encryption').value = 'tls';
        const username = document.getElementById('mail_username');
        const fromAddress = document.getElementById('mail_from_address');
        if (username && fromAddress && fromAddress.value.trim() === '' && username.value.trim() !== '') {
            fromAddress.value = username.value.trim();
        }
    });

    document.getElementById('resetSubmittedTemplate')?.addEventListener('click', () => {
        document.getElementById('mail_submitted_subject').value = defaults.mail_submitted_subject;
        document.getElementById('mail_submitted_header_title').value = defaults.mail_submitted_header_title;
        document.getElementById('mail_submitted_accent_color').value = defaults.mail_submitted_accent_color;
        document.getElementById('mail_submitted_accent_picker').value = defaults.mail_submitted_accent_color;
        document.getElementById('mail_submitted_greeting').value = defaults.mail_submitted_greeting;
        document.getElementById('mail_submitted_intro').value = defaults.mail_submitted_intro;
        document.getElementById('mail_submitted_show_lookup_button').checked = Boolean(defaults.mail_submitted_show_lookup_button);
        document.getElementById('mail_submitted_show_pdf_button').checked = Boolean(defaults.mail_submitted_show_pdf_button);
        document.getElementById('mail_submitted_footer').value = defaults.mail_submitted_footer;
        document.getElementById('mail_status_enabled').checked = Boolean(defaults.mail_status_enabled);
        document.getElementById('mail_status_approved_subject').value = defaults.mail_status_approved_subject;
        document.getElementById('mail_status_approved_header').value = defaults.mail_status_approved_header;
        document.getElementById('mail_status_rejected_subject').value = defaults.mail_status_rejected_subject;
        document.getElementById('mail_status_rejected_header').value = defaults.mail_status_rejected_header;
        document.getElementById('mail_status_body').value = defaults.mail_status_body;
        document.getElementById('mail_status_footer').value = defaults.mail_status_footer;
        document.getElementById('mail_reminder_subject').value = defaults.mail_reminder_subject;
        document.getElementById('mail_reminder_header').value = defaults.mail_reminder_header;
        document.getElementById('mail_reminder_body').value = defaults.mail_reminder_body;
        document.getElementById('mail_reminder_footer').value = defaults.mail_reminder_footer;
        updatePreview();
    });

    const updatePreview = () => {
        const color = /^#[0-9a-fA-F]{6}$/.test(accentInput.value) ? accentInput.value : '#4f46e5';
        document.getElementById('previewSubject').textContent = replaceTokens(document.getElementById('mail_submitted_subject').value);
        document.getElementById('previewHeaderTitle').textContent = replaceTokens(document.getElementById('mail_submitted_header_title').value);
        document.getElementById('previewGreeting').textContent = replaceTokens(document.getElementById('mail_submitted_greeting').value);
        document.getElementById('previewIntro').textContent = replaceTokens(document.getElementById('mail_submitted_intro').value);
        document.getElementById('previewFooter').textContent = replaceTokens(document.getElementById('mail_submitted_footer').value);
        document.getElementById('previewBanner').style.background = color;
        document.getElementById('previewCode').style.color = color;
        const lookupBtn = document.getElementById('previewLookupBtn');
        lookupBtn.style.background = color;
        lookupBtn.classList.toggle('hidden', !document.getElementById('mail_submitted_show_lookup_button').checked);
        document.getElementById('previewPdfBtn').classList.toggle('hidden', !document.getElementById('mail_submitted_show_pdf_button').checked);
    };

    document.querySelectorAll('.preview-sync').forEach((el) => {
        el.addEventListener('input', updatePreview);
        el.addEventListener('change', updatePreview);
    });

    updatePreview();
});
</script>
@endPushOnce
