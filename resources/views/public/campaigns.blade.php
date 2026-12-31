@extends('layouts.app')
@section('title', 'Danh sách sự kiện')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-7 sm:px-5 sm:py-12">
    <div class="mb-7 flex flex-wrap items-end justify-between gap-4">
        <div>
            <p class="text-xs font-semibold uppercase tracking-wider text-indigo-600 sm:text-sm">Đăng ký trực tuyến</p>
            <h1 class="mt-1.5 text-2xl font-bold sm:mt-2 sm:text-3xl">Các đợt đang mở</h1>
            <p class="mt-2 text-sm text-slate-500">Người đăng ký không cần tài khoản. Chọn chương trình bên dưới và điền thông tin để nhận mã QR ngay.</p>
        </div>
        <a href="{{ route('public.lookup') }}" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-2.5 text-center text-sm font-semibold text-slate-700 hover:bg-slate-50 sm:w-auto">Tra cứu hồ sơ đã đăng ký</a>
    </div>
    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse($campaigns as $campaign)
        @php
            $remaining = $campaign->max_slots !== null ? max(0, $campaign->max_slots - $campaign->active_registrations_count) : null;
        @endphp
        <article class="glass flex flex-col justify-between rounded-2xl p-6">
            <div>
                <div class="mb-4 flex items-center justify-between gap-2">
                    <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Đang mở</span>
                    <span class="text-xs font-medium {{ $remaining === 0 ? 'text-red-600' : 'text-slate-500' }}">
                        @if($remaining === null)
                            Không giới hạn chỗ
                        @elseif($remaining === 0)
                            Đã hết chỗ
                        @else
                            Còn {{ $remaining }} chỗ
                        @endif
                    </span>
                </div>
                <h2 class="text-xl font-bold">{{ $campaign->title }}</h2>
                <p class="mt-2 min-h-12 text-sm text-slate-600">{{ $campaign->description ?: 'Nhấn Đăng ký ngay để xem thông tin chi tiết và điền phiếu.' }}</p>
            </div>
            <div class="mt-5 border-t pt-4 text-sm text-slate-500">
                <div>Hạn đăng ký: {{ $campaign->end_at?->format('d/m/Y H:i') ?? 'Không giới hạn' }}</div>
                <a href="{{ route('public.register', $campaign->slug) }}" class="mt-4 block rounded-xl bg-indigo-600 px-4 py-3 text-center font-semibold text-white hover:bg-indigo-700">Đăng ký ngay</a>
            </div>
        </article>
        @empty
        <div class="col-span-full rounded-2xl border border-dashed p-12 text-center text-slate-500">Hiện chưa có đợt đăng ký nào đang mở.</div>
        @endforelse
    </div>
</section>
@endsection
