@extends('layouts.admin')
@section('title', 'Check-in QR - '.$campaign->title)
@section('content')
<div class="mb-5 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="text-sm text-indigo-600">← Danh sách {{ $campaign->title }}</a>
        <h1 class="mt-1.5 text-2xl font-bold sm:mt-2 sm:text-3xl">Check-in bằng mã QR</h1>
    </div>
    <a href="{{ route('admin.campaigns.report', $campaign) }}" class="rounded-xl border bg-white px-4 py-2 text-sm font-semibold">Xem báo cáo</a>
</div>

<div class="mt-4 grid gap-6 lg:grid-cols-2">
    <div class="order-first rounded-2xl bg-white p-4 shadow-sm sm:p-6 lg:order-none">
        <h2 class="text-base font-bold sm:text-lg">Quét mã QR hoặc nhập mã đăng ký / SĐT</h2>
        <form id="checkinForm" method="POST" action="{{ route('admin.campaigns.checkin.store', $campaign) }}" class="mt-3.5 space-y-3.5 sm:mt-4 sm:space-y-4">
            @csrf
            <input id="checkinCodeInput" name="code" required autofocus placeholder="Nhập mã REG-2026-0001, SĐT hoặc dán URL" class="w-full rounded-xl border border-slate-300 px-4 py-3.5 text-base outline-none focus:border-indigo-500">
            <label class="flex items-center gap-2 text-sm text-slate-600">
                <input id="allowPendingCheckbox" type="checkbox" name="allow_pending" value="1" class="h-4 w-4">
                Cho phép check-in hồ sơ đang chờ duyệt
            </label>
            <button class="w-full rounded-xl bg-emerald-600 py-3.5 text-base font-bold text-white hover:bg-emerald-700">Xác nhận check-in</button>
        </form>
        <div id="checkinResult" class="mt-4 hidden rounded-xl border p-4 text-sm"></div>

        <div class="mt-5 border-t pt-4 sm:mt-6 sm:pt-5">
            <div class="flex items-center justify-between gap-2">
                <h3 class="text-sm font-bold">Quét bằng camera</h3>
                <button type="button" id="toggleCameraBtn" class="rounded-xl border border-indigo-200 bg-indigo-50 px-4 py-2 text-xs font-bold text-indigo-700">Bật camera</button>
            </div>
            <p id="cameraNotice" class="mt-2 text-xs text-slate-500">Hỗ trợ camera trên trình duyệt có BarcodeDetector (Chrome/Edge/Android). Bạn cũng có thể dùng máy quét mã vạch USB trực tiếp vào ô nhập ở trên.</p>
            <video id="qrVideo" class="mt-3 hidden max-h-72 w-full rounded-xl border bg-black object-cover" playsinline></video>
        </div>
    </div>

    <div class="space-y-4">
        <div class="grid grid-cols-2 gap-3 sm:gap-4">
            <div class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Đã duyệt</div>
                <div id="statApproved" class="mt-1.5 text-2xl font-bold sm:mt-2 sm:text-3xl">{{ $approvedCount }}</div>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Đã check-in</div>
                <div id="statCheckedIn" class="mt-1.5 text-2xl font-bold text-emerald-600 sm:mt-2 sm:text-3xl">{{ $checkedInCount }}</div>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Chưa check-in</div>
                <div id="statNotCheckedIn" class="mt-1.5 text-2xl font-bold text-slate-900 sm:mt-2 sm:text-3xl">{{ $notCheckedInCount }}</div>
            </div>
            <div class="rounded-2xl bg-white p-4 shadow-sm sm:p-5">
                <div class="text-xs font-semibold uppercase text-slate-500">Chờ duyệt</div>
                <div class="mt-1.5 text-2xl font-bold text-amber-600 sm:mt-2 sm:text-3xl">{{ $pendingCount }}</div>
            </div>
        </div>

        @php
            $percent = $approvedCount > 0 ? min(100, (int) round(($checkedInCount / $approvedCount) * 100)) : 0;
        @endphp
        <div class="rounded-2xl bg-white p-4 shadow-sm">
            <div class="mb-1 flex justify-between text-xs font-semibold text-slate-600">
                <span>Tiến độ check-in</span>
                <span>{{ $percent }}%</span>
            </div>
            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full bg-emerald-500" style="width: {{ $percent }}%"></div>
            </div>
        </div>

        <div class="overflow-hidden rounded-2xl bg-white shadow-sm">
            <div class="border-b px-4 py-3.5 sm:px-6 sm:py-4"><h2 class="text-base font-bold sm:text-lg">Check-in gần nhất</h2></div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-slate-50 text-left text-slate-500">
                        <tr>
                            <th class="p-3">Mã / Họ tên</th>
                            <th class="p-3">Thời gian</th>
                            <th class="hidden p-3 sm:table-cell">Người quét</th>
                            <th class="p-3"></th>
                        </tr>
                    </thead>
                    <tbody id="recentCheckinsBody">
                        @forelse($recentCheckins as $item)
                            <tr class="border-t">
                                <td class="p-3">
                                    <div class="font-semibold">{{ $item->full_name }}</div>
                                    <div class="text-xs text-slate-500">{{ $item->reg_code }} · {{ $item->phone }}</div>
                                </td>
                                <td class="p-3 whitespace-nowrap text-xs">{{ $item->checked_in_at?->format('H:i d/m') }}</td>
                                <td class="hidden p-3 text-xs text-slate-500 sm:table-cell">{{ $item->checkedInBy?->name ?? '-' }}</td>
                                <td class="p-3 text-right">
                                    <form method="POST" action="{{ route('admin.registrations.checkin.destroy', $item) }}" onsubmit="return confirm('Hủy trạng thái check-in?')">
                                        @csrf @method('DELETE')
                                        <button class="rounded border px-2 py-1 text-xs text-red-600">Hủy</button>
                                    </form>
                                </td>
                            </tr>
                    @empty
                        <tr id="emptyCheckinRow"><td colspan="4" class="p-8 text-center text-slate-500">Chưa có lượt check-in nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    </div>
</div>

@pushOnce('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('checkinForm');
    const input = document.getElementById('checkinCodeInput');
    const allowPending = document.getElementById('allowPendingCheckbox');
    const resultBox = document.getElementById('checkinResult');
    const tbody = document.getElementById('recentCheckinsBody');
    const checkedInEl = document.getElementById('statCheckedIn');
    const notCheckedInEl = document.getElementById('statNotCheckedIn');

    const showResult = (ok, message) => {
        resultBox.classList.remove('hidden', 'border-emerald-200', 'bg-emerald-50', 'text-emerald-800', 'border-red-200', 'bg-red-50', 'text-red-700');
        if (ok) {
            resultBox.classList.add('border-emerald-200', 'bg-emerald-50', 'text-emerald-800');
        } else {
            resultBox.classList.add('border-red-200', 'bg-red-50', 'text-red-700');
        }
        resultBox.textContent = message;
    };

    const submitCode = async (rawCode) => {
        const code = rawCode.trim();
        if (!code) return;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('input[name="_token"]').value,
                },
                body: JSON.stringify({
                    code,
                    allow_pending: allowPending.checked ? 1 : 0,
                }),
            });
            const data = await response.json();
            showResult(Boolean(data.ok), data.message || 'Đã xử lý.');
            if (data.ok && data.registration) {
                document.getElementById('emptyCheckinRow')?.remove();
                const tr = document.createElement('tr');
                tr.className = 'border-t bg-emerald-50/40';
                tr.innerHTML = `<td class="p-3"><div class="font-semibold"></div><div class="text-xs text-slate-500"></div></td><td class="p-3 whitespace-nowrap text-xs"></td><td class="p-3 text-xs text-slate-500">Vừa quét</td><td class="p-3"></td>`;
                tr.querySelector('.font-semibold').textContent = data.registration.full_name;
                tr.querySelector('.text-slate-500').textContent = `${data.registration.reg_code} · ${data.registration.phone}`;
                tr.children[1].textContent = data.registration.checked_in_at || '';
                tbody.prepend(tr);
                if (checkedInEl) checkedInEl.textContent = String(Number(checkedInEl.textContent || 0) + 1);
                if (notCheckedInEl && data.registration.status_label === 'Đã xác nhận') {
                    notCheckedInEl.textContent = String(Math.max(0, Number(notCheckedInEl.textContent || 0) - 1));
                }
            }
        } catch {
            form.submit();
            return;
        }
        input.value = '';
        input.focus();
    };

    form.addEventListener('submit', (event) => {
        event.preventDefault();
        submitCode(input.value);
    });

    const toggleBtn = document.getElementById('toggleCameraBtn');
    const video = document.getElementById('qrVideo');
    const notice = document.getElementById('cameraNotice');
    let stream = null;
    let scanning = false;
    let lastScanned = '';
    let lastScanTime = 0;

    const stopCamera = () => {
        scanning = false;
        if (stream) {
            stream.getTracks().forEach((track) => track.stop());
            stream = null;
        }
        video.classList.add('hidden');
        toggleBtn.textContent = 'Bật camera';
    };

    toggleBtn?.addEventListener('click', async () => {
        if (stream) {
            stopCamera();
            return;
        }
        if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
            notice.textContent = 'Trình duyệt hiện tại chưa hỗ trợ quét QR trực tiếp bằng camera. Vui lòng dùng máy quét USB hoặc nhập mã thủ công.';
            return;
        }
        try {
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: 'environment' } });
            video.srcObject = stream;
            await video.play();
            video.classList.remove('hidden');
            toggleBtn.textContent = 'Tắt camera';
            scanning = true;
            const detector = new BarcodeDetector({ formats: ['qr_code'] });
            const loop = async () => {
                if (!scanning) return;
                try {
                    const barcodes = await detector.detect(video);
                    if (barcodes.length > 0) {
                        const raw = barcodes[0].rawValue || '';
                        const now = Date.now();
                        if (raw && (raw !== lastScanned || now - lastScanTime > 4000)) {
                            lastScanned = raw;
                            lastScanTime = now;
                            await submitCode(raw);
                        }
                    }
                } catch {}
                requestAnimationFrame(loop);
            };
            requestAnimationFrame(loop);
        } catch {
            notice.textContent = 'Không thể truy cập camera. Vui lòng kiểm tra quyền camera của trình duyệt.';
        }
    });
});
</script>
@endPushOnce
@endsection
