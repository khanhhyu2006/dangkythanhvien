@extends('layouts.admin')
@section('title', 'Tổng quan - SmartList')
@section('content')
<div class="mb-7 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600">Bảng điều khiển</p>
        <h1 class="mt-0.5 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Tổng quan hệ thống</h1>
    </div>
    <a href="{{ route('admin.campaigns.index') }}" class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm shadow-indigo-500/20 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">Quản lý chiến dịch</a>
</div>

<details @if($totalCampaigns === 0) open @endif class="mb-6 rounded-2xl border border-indigo-200 bg-indigo-50/70 p-5">
    <summary class="cursor-pointer text-sm font-bold text-indigo-800">Hướng dẫn nhanh 3 bước cho người mới</summary>
    <div class="mt-4 grid gap-3 text-sm md:grid-cols-3">
        <a href="{{ route('admin.campaigns.index') }}" class="rounded-xl bg-white p-4 shadow-sm hover:ring-2 hover:ring-indigo-300">
            <div class="text-xs font-bold text-indigo-600">Bước 1</div>
            <div class="mt-1 font-bold text-slate-900">Tạo chiến dịch</div>
            <p class="mt-1 text-xs text-slate-500">Chọn mục đích (Sự kiện, Tuyển thành viên, Khảo sát...) để hệ thống tự gợi ý câu hỏi.</p>
        </a>
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <div class="text-xs font-bold text-indigo-600">Bước 2</div>
            <div class="mt-1 font-bold text-slate-900">Chia sẻ link hoặc mã QR</div>
            <p class="mt-1 text-xs text-slate-500">Bấm <b>Chia sẻ / QR</b> trên thẻ chiến dịch để chép link hoặc tải ảnh QR gửi mọi người.</p>
        </div>
        <div class="rounded-xl bg-white p-4 shadow-sm">
            <div class="text-xs font-bold text-indigo-600">Bước 3</div>
            <div class="mt-1 font-bold text-slate-900">Duyệt, Check-in &amp; Xuất file</div>
            <p class="mt-1 text-xs text-slate-500">Vào <b>Quản lý danh sách</b> để duyệt hồ sơ, quét QR check-in hoặc xuất PDF/Word/Excel.</p>
        </div>
    </div>
</details>

<div class="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase text-slate-500">Tổng chiến dịch</span>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-slate-100 text-slate-600">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
            </span>
        </div>
        <div class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $totalCampaigns }}</div>
        <div class="mt-1.5 text-xs text-slate-500">{{ $openCampaigns }} mở · {{ $draftCampaigns }} nháp · {{ $closedCampaigns }} đóng</div>
    </div>
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase text-slate-500">Tổng đăng ký</span>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-indigo-50 text-indigo-600">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" /></svg>
            </span>
        </div>
        <div class="mt-2 text-2xl font-extrabold text-indigo-600 sm:text-3xl">{{ $totalRegistrations }}</div>
        <div class="mt-1.5 text-xs text-slate-500">Hôm nay: <b>{{ $todayRegistrations }}</b> · 7 ngày: <b>{{ $last7DaysRegistrations }}</b></div>
    </div>
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase text-slate-500">Đã duyệt</span>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-emerald-50 text-emerald-600">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
            </span>
        </div>
        <div class="mt-2 text-2xl font-extrabold text-emerald-600 sm:text-3xl">{{ $approvedRegistrations }}</div>
        <div class="mt-1.5 text-xs text-slate-500">{{ $pendingRegistrations }} chờ · {{ $rejectedRegistrations }} từ chối</div>
    </div>
    <div class="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-sm transition-all duration-200 hover:-translate-y-0.5 hover:shadow-md sm:p-5">
        <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase text-slate-500">Đã check-in</span>
            <span class="grid h-8 w-8 place-items-center rounded-lg bg-violet-50 text-violet-600">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4v1m6 11h2m-6 0h-2v4m0-11v3m0 0h.01M12 12h4.01M16 20h4M4 12h4m12 0h.01M5 8h2a1 1 0 001-1V5a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1zm12 0h2a1 1 0 001-1V5a1 1 0 00-1-1h-2a1 1 0 00-1 1v2a1 1 0 001 1zM5 20h2a1 1 0 001-1v-2a1 1 0 00-1-1H5a1 1 0 00-1 1v2a1 1 0 001 1z" /></svg>
            </span>
        </div>
        <div class="mt-2 text-2xl font-extrabold text-slate-900 sm:text-3xl">{{ $checkedInRegistrations }}</div>
        @php
            $checkinRate = $approvedRegistrations > 0 ? round(($checkedInRegistrations / $approvedRegistrations) * 100) : 0;
        @endphp
        <div class="mt-1.5 text-xs text-slate-500">{{ $checkinRate }}% trên tổng đã duyệt</div>
    </div>
</div>

@php
    $maxDaily = max(1, collect($dailySeries)->max('count') ?? 1);
@endphp
<div class="mt-6 rounded-2xl bg-white p-4 shadow-sm sm:p-6">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-base font-bold sm:text-lg">Lượt đăng ký 14 ngày gần nhất</h2>
        <span class="text-xs text-slate-500">Tổng: {{ collect($dailySeries)->sum('count') }} lượt</span>
    </div>
    <div class="overflow-x-auto">
        <div class="flex h-48 min-w-[420px] items-end gap-2">
            @foreach($dailySeries as $point)
                @php
                    $height = $point['count'] > 0 ? max(8, (int) round(($point['count'] / $maxDaily) * 100)) : 2;
                @endphp
                <div class="flex h-full flex-1 flex-col items-center justify-end gap-1" title="{{ $point['label'] }}: {{ $point['count'] }} lượt">
                    <span class="text-[10px] font-semibold text-slate-600">{{ $point['count'] > 0 ? $point['count'] : '' }}</span>
                    <div class="w-full rounded-t-md {{ $point['count'] > 0 ? 'bg-indigo-500' : 'bg-slate-200' }}" style="height: {{ $height }}%"></div>
                    <span class="text-[10px] text-slate-500">{{ $point['label'] }}</span>
                </div>
            @endforeach
        </div>
    </div>
</div>

<div class="mt-6 grid gap-6 xl:grid-cols-3">
    <div class="overflow-hidden rounded-2xl bg-white shadow-sm xl:col-span-2">
        <div class="border-b px-6 py-4"><h2 class="text-lg font-bold">Tiến độ chiến dịch</h2></div>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-slate-50 text-left text-slate-500">
                    <tr>
                        <th class="p-4">Chiến dịch</th>
                        <th class="p-4">Slot</th>
                        <th class="p-4">Đã duyệt</th>
                        <th class="p-4">Check-in</th>
                        <th class="p-4">Lối tắt</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($campaigns as $campaign)
                        <tr class="border-t">
                            <td class="p-4">
                                <div class="font-semibold">{{ $campaign->title }}</div>
                                <div class="text-xs text-slate-500">{{ $campaign->slug }}</div>
                            </td>
                            <td class="p-4 whitespace-nowrap">{{ $campaign->active_count }}/{{ $campaign->max_slots ?? '∞' }}</td>
                            <td class="p-4">{{ $campaign->approved_count }}</td>
                            <td class="p-4">{{ $campaign->checked_in_count }}</td>
                            <td class="p-4">
                                <div class="flex flex-wrap gap-1.5 text-xs">
                                    <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="rounded border px-2 py-1">Danh sách</a>
                                    <a href="{{ route('admin.campaigns.checkin', $campaign) }}" class="rounded border border-emerald-200 px-2 py-1 text-emerald-700">Check-in</a>
                                    <a href="{{ route('admin.campaigns.report', $campaign) }}" class="rounded border border-indigo-200 px-2 py-1 text-indigo-700">Báo cáo</a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-8 text-center text-slate-500">Chưa có chiến dịch nào.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rounded-2xl bg-white p-6 shadow-sm">
        <h2 class="mb-4 text-lg font-bold">Đăng ký mới nhất</h2>
        <div class="space-y-3">
            @forelse($recentRegistrations as $item)
                <a href="{{ route('admin.registrations.show', $item) }}" class="block rounded-xl border p-3 hover:border-indigo-300">
                    <div class="flex items-start justify-between gap-2">
                        <b class="text-sm">{{ $item->full_name }}</b>
                        <span class="whitespace-nowrap rounded-full px-2 py-0.5 text-[10px] font-semibold {{ $item->status==='approved'?'bg-emerald-50 text-emerald-700':($item->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ $item->statusLabel() }}</span>
                    </div>
                    <div class="mt-1 text-xs text-slate-500">{{ $item->campaign?->title }} · {{ $item->reg_code }}</div>
                    <div class="mt-0.5 text-[11px] text-slate-400">{{ $item->created_at?->format('d/m/Y H:i') }}</div>
                </a>
            @empty
                <p class="text-sm text-slate-500">Chưa có đăng ký nào.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
