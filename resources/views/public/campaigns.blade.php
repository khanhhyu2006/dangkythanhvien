@extends('layouts.app')
@section('title', 'Danh sách sự kiện')
@section('content')
<section class="mx-auto max-w-7xl px-5 py-12">
    <div class="mb-8">
        <p class="text-sm font-semibold uppercase tracking-wider text-indigo-600">Đăng ký trực tuyến</p>
        <h1 class="mt-2 text-3xl font-bold">Các đợt đang mở</h1>
        <p class="mt-2 text-sm text-slate-500">Người đăng ký không cần tài khoản. Chỉ quản trị viên mới cần đăng nhập để xem và duyệt danh sách.</p>
    </div>
    <div class="grid gap-5 md:grid-cols-2 lg:grid-cols-3">
        @forelse($campaigns as $campaign)
        <article class="glass rounded-2xl p-6">
            <div class="mb-4 flex items-center justify-between">
                <span class="rounded-full bg-emerald-50 px-3 py-1 text-xs font-semibold text-emerald-700">Đang mở</span>
                <span class="text-xs text-slate-500">{{ $campaign->registrations()->count() }}/{{ $campaign->max_slots ?? '∞' }}</span>
            </div>
            <h2 class="text-xl font-bold">{{ $campaign->title }}</h2>
            <p class="mt-2 min-h-12 text-sm text-slate-600">{{ $campaign->description }}</p>
            <div class="mt-5 border-t pt-4 text-sm text-slate-500">
                <div>Hạn: {{ $campaign->end_at?->format('d/m/Y H:i') ?? 'Không giới hạn' }}</div>
                <a href="{{ route('public.register', $campaign->slug) }}" class="mt-4 block rounded-xl bg-indigo-600 px-4 py-3 text-center font-semibold text-white">Đăng ký ngay</a>
            </div>
        </article>
        @empty
        <div class="col-span-full rounded-2xl border border-dashed p-12 text-center text-slate-500">Hiện chưa có đợt đăng ký nào đang mở.</div>
        @endforelse
    </div>
</section>
@endsection
