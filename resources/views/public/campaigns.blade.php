@extends('layouts.app')
@section('title', 'Danh sách sự kiện')
@section('content')
<section class="mx-auto max-w-7xl px-4 py-7 sm:px-5 sm:py-12">
    <div class="mb-8 rounded-3xl border border-indigo-100/80 bg-gradient-to-br from-white via-indigo-50/40 to-violet-50/40 p-6 shadow-sm sm:p-9">
        <div class="flex flex-wrap items-end justify-between gap-5">
            <div class="max-w-2xl">
                <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200/70">
                    <span class="h-1.5 w-1.5 rounded-full bg-indigo-600"></span>
                    Đăng ký trực tuyến
                </span>
                <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-4xl">Các đợt đăng ký đang mở</h1>
                <p class="mt-2.5 text-sm leading-relaxed text-slate-600 sm:text-base">Người đăng ký không cần tài khoản. Chọn chương trình bên dưới và điền thông tin để nhận mã QR check-in ngay lập tức.</p>
            </div>
            <a href="{{ route('public.lookup') }}" class="inline-flex w-full items-center justify-center gap-2 rounded-xl border border-slate-200 bg-white px-5 py-3 text-sm font-semibold text-slate-700 shadow-xs transition-all duration-200 hover:border-indigo-200 hover:bg-indigo-50/50 hover:text-indigo-700 sm:w-auto">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                <span>Tra cứu hồ sơ đã đăng ký</span>
            </a>
        </div>
    </div>

    <div class="grid gap-6 md:grid-cols-2 lg:grid-cols-3">
        @forelse($campaigns as $campaign)
        @php
            $remaining = $campaign->max_slots !== null ? max(0, $campaign->max_slots - $campaign->active_registrations_count) : null;
            $percent = $campaign->max_slots > 0 ? min(100, (int) round(($campaign->active_registrations_count / $campaign->max_slots) * 100)) : null;
        @endphp
        <article class="glass group flex flex-col justify-between overflow-hidden rounded-3xl transition-all duration-200 hover:-translate-y-0.5 hover:shadow-xl">
            <div class="h-1.5 w-full bg-gradient-to-r {{ $remaining === 0 ? 'from-rose-500 to-amber-500' : 'from-indigo-600 via-violet-600 to-sky-500' }}"></div>
            <div class="flex flex-1 flex-col justify-between p-6">
                <div>
                    <div class="mb-4 flex items-center justify-between gap-2">
                        <span class="inline-flex items-center gap-1.5 rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700 ring-1 ring-emerald-200/70">
                            <span class="h-1.5 w-1.5 rounded-full bg-emerald-500"></span>
                            Đang mở
                        </span>
                        <span class="text-xs font-semibold {{ $remaining === 0 ? 'text-rose-600' : 'text-slate-500' }}">
                            @if($remaining === null)
                                Không giới hạn chỗ
                            @elseif($remaining === 0)
                                Đã hết chỗ
                            @else
                                Còn {{ $remaining }} chỗ
                            @endif
                        </span>
                    </div>
                    <h2 class="text-xl font-bold tracking-tight text-slate-900 group-hover:text-indigo-700 transition-colors">{{ $campaign->title }}</h2>
                    <p class="mt-2 min-h-12 text-sm leading-relaxed text-slate-600">{{ $campaign->description ?: 'Nhấn Đăng ký ngay để xem thông tin chi tiết và điền phiếu.' }}</p>

                    @if($percent !== null)
                        <div class="mt-4">
                            <div class="mb-1 flex items-center justify-between text-[11px] font-medium text-slate-500">
                                <span>Đã đăng ký</span>
                                <span>{{ $campaign->active_registrations_count }} / {{ $campaign->max_slots }}</span>
                            </div>
                            <div class="h-2 w-full overflow-hidden rounded-full bg-slate-100">
                                <div class="h-full rounded-full {{ $remaining === 0 ? 'bg-rose-500' : 'bg-gradient-to-r from-indigo-500 to-violet-500' }}" style="width: {{ $percent }}%"></div>
                            </div>
                        </div>
                    @endif
                </div>

                <div class="mt-6 border-t border-slate-100 pt-4 text-sm text-slate-500">
                    <div class="flex items-center gap-1.5 text-xs">
                        <svg class="h-4 w-4 shrink-0 text-slate-400" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" /></svg>
                        <span>Hạn đăng ký: <b class="text-slate-700">{{ $campaign->end_at?->format('d/m/Y H:i') ?? 'Không giới hạn' }}</b></span>
                    </div>
                    <a href="{{ route('public.register', $campaign->slug) }}" class="mt-4 flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 text-center font-semibold text-white shadow-md shadow-indigo-500/20 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">
                        <span>Đăng ký ngay</span>
                        <svg class="h-4 w-4 transition-transform duration-200 group-hover:translate-x-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6" /></svg>
                    </a>
                </div>
            </div>
        </article>
        @empty
        <div class="col-span-full rounded-3xl border border-dashed border-slate-300 bg-white/80 p-12 text-center text-slate-500">Hiện chưa có đợt đăng ký nào đang mở.</div>
        @endforelse
    </div>
</section>
@endsection
