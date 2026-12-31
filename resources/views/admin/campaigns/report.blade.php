@extends('layouts.admin')
@section('title', 'Báo cáo - '.$campaign->title)
@section('content')
<div class="mb-6 flex flex-wrap items-start justify-between gap-3">
    <div>
        <a href="{{ route('admin.campaigns.index') }}" class="text-sm text-indigo-600">← Chiến dịch</a>
        <h1 class="mt-2 text-3xl font-bold">Báo cáo: {{ $campaign->title }}</h1>
    </div>
    <div class="flex gap-2">
        <a href="{{ route('admin.campaigns.registrations', $campaign) }}" class="rounded-xl border bg-white px-4 py-2.5 text-sm font-semibold">Danh sách</a>
        <a href="{{ route('admin.campaigns.checkin', $campaign) }}" class="rounded-xl border border-emerald-300 bg-emerald-50 px-4 py-2.5 text-sm font-semibold text-emerald-700">Check-in QR</a>
        <button type="button" onclick="window.print()" class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">In báo cáo</button>
    </div>
</div>

<div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Tổng hồ sơ</div>
        <div class="mt-2 text-3xl font-bold">{{ $total }}</div>
        <div class="mt-2 text-xs text-slate-500">{{ $approved }} duyệt · {{ $pending }} chờ · {{ $rejected }} từ chối</div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Lấp đầy slot</div>
        <div class="mt-2 text-3xl font-bold text-indigo-600">{{ $active }}/{{ $campaign->max_slots ?? '∞' }}</div>
        @if($slotUsagePercent !== null)
            <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
                <div class="h-full bg-indigo-500" style="width: {{ $slotUsagePercent }}%"></div>
            </div>
            <div class="mt-1 text-xs text-slate-500">{{ $slotUsagePercent }}% đã sử dụng</div>
        @else
            <div class="mt-2 text-xs text-slate-500">Không giới hạn số lượng</div>
        @endif
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Đã duyệt</div>
        <div class="mt-2 text-3xl font-bold text-emerald-600">{{ $approved }}</div>
        <div class="mt-2 text-xs text-slate-500">{{ $total > 0 ? round(($approved / $total) * 100) : 0 }}% tổng hồ sơ</div>
    </div>
    <div class="rounded-2xl bg-white p-5 shadow-sm">
        <div class="text-xs font-semibold uppercase text-slate-500">Đã check-in</div>
        <div class="mt-2 text-3xl font-bold text-slate-900">{{ $checkedIn }}</div>
        <div class="mt-2 h-2 w-full overflow-hidden rounded-full bg-slate-100">
            <div class="h-full bg-emerald-500" style="width: {{ $checkinPercent }}%"></div>
        </div>
        <div class="mt-1 text-xs text-slate-500">{{ $checkinPercent }}% trên tổng đã duyệt</div>
    </div>
</div>

@php
    $maxDaily = max(1, collect($dailySeries)->max('count') ?? 1);
@endphp
<div class="mt-6 rounded-2xl bg-white p-6 shadow-sm">
    <div class="mb-4 flex items-center justify-between">
        <h2 class="text-lg font-bold">Biểu đồ đăng ký 14 ngày gần nhất</h2>
        <span class="text-xs text-slate-500">Tổng: {{ collect($dailySeries)->sum('count') }} lượt</span>
    </div>
    <div class="flex h-44 items-end gap-2">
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

<div class="mt-6 space-y-5">
    <h2 class="text-xl font-bold">Phân tích câu hỏi & khảo sát</h2>
    @forelse($fieldAnalytics as $block)
        <div class="rounded-2xl bg-white p-6 shadow-sm">
            @if($block['type'] === 'rating')
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-bold">{{ $block['label'] }}</h3>
                    <div class="rounded-full bg-amber-50 px-3 py-1 text-sm font-bold text-amber-700">Trung bình: {{ $block['average'] }}/5 ({{ $block['responses'] }} lượt)</div>
                </div>
                <div class="mt-4 space-y-2">
                    @for($star = 5; $star >= 1; $star--)
                        <div class="flex items-center gap-3 text-sm">
                            <span class="w-14 font-semibold">{{ $star }} sao</span>
                            <div class="h-3 flex-1 overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full bg-amber-400" style="width: {{ $block['percents'][$star] }}%"></div>
                            </div>
                            <span class="w-20 text-right text-xs text-slate-600">{{ $block['counts'][$star] }} ({{ $block['percents'][$star] }}%)</span>
                        </div>
                    @endfor
                </div>
            @elseif($block['type'] === 'likert')
                <h3 class="text-lg font-bold">{{ $block['label'] }}</h3>
                <div class="mt-4 overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-slate-50 text-left text-slate-500">
                            <tr>
                                <th class="p-3">Tiêu chí</th>
                                <th class="p-3 text-center">Lượt</th>
                                <th class="p-3 text-center">Điểm TB</th>
                                <th class="p-3 text-center">1</th>
                                <th class="p-3 text-center">2</th>
                                <th class="p-3 text-center">3</th>
                                <th class="p-3 text-center">4</th>
                                <th class="p-3 text-center">5</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($block['criteria'] as $criterion)
                                <tr class="border-t">
                                    <td class="p-3 font-medium">{{ $criterion['label'] }}</td>
                                    <td class="p-3 text-center">{{ $criterion['responses'] }}</td>
                                    <td class="p-3 text-center font-bold text-indigo-700">{{ $criterion['average'] }}/5</td>
                                    @for($score = 1; $score <= 5; $score++)
                                        <td class="p-3 text-center text-xs text-slate-600">{{ $criterion['counts'][$score] }}</td>
                                    @endfor
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @else
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h3 class="text-lg font-bold">{{ $block['label'] }}</h3>
                    <span class="text-xs text-slate-500">{{ $block['responses'] }} phản hồi</span>
                </div>
                <div class="mt-4 space-y-2.5">
                    @foreach($block['items'] as $choice)
                        <div class="text-sm">
                            <div class="mb-1 flex justify-between">
                                <span>{{ $choice['label'] }}</span>
                                <span class="text-xs font-semibold text-slate-600">{{ $choice['count'] }} ({{ $choice['percent'] }}%)</span>
                            </div>
                            <div class="h-2.5 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full bg-indigo-500" style="width: {{ $choice['percent'] }}%"></div>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    @empty
        <div class="rounded-2xl border border-dashed bg-white p-10 text-center text-slate-500">Chiến dịch này chưa có trường lựa chọn, rating hoặc Likert để thống kê.</div>
    @endforelse
</div>
@endsection
