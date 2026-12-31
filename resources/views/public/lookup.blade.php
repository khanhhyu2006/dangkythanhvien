@extends('layouts.app')
@section('title', 'Tra cứu đăng ký')
@section('content')
<section class="mx-auto max-w-2xl px-4 py-7 sm:px-5 sm:py-12">
    <div class="glass overflow-hidden rounded-2xl sm:rounded-3xl">
        <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-violet-600 to-sky-500"></div>
        <div class="p-5 sm:p-8">
            <span class="inline-flex items-center gap-1.5 rounded-full bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-200/70">
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                Tra cứu nhanh
            </span>
            <h1 class="mt-3 text-2xl font-extrabold tracking-tight text-slate-900 sm:text-3xl">Tra cứu thông tin đăng ký</h1>
            <p class="mt-1.5 text-sm text-slate-500">Nhập mã đăng ký (ví dụ: <b>REG-2026-0001</b>) hoặc số điện thoại đã dùng khi đăng ký.</p>
            <form class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:gap-3" method="GET">
                <input name="ma" value="{{ $query }}" placeholder="Nhập mã đăng ký hoặc số điện thoại..." class="min-w-0 flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 text-base outline-none transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 sm:text-sm">
                <button class="inline-flex items-center justify-center gap-2 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-6 py-3 font-semibold text-white shadow-md shadow-indigo-500/20 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" /></svg>
                    <span>Tìm</span>
                </button>
            </form>
            @if($query !== '')
                @if($registrations->isNotEmpty())
                    <div class="mt-6 space-y-4">
                        @foreach($registrations as $item)
                            <div class="rounded-2xl border border-slate-200/90 bg-white p-5 shadow-xs">
                                <div class="flex items-start justify-between gap-3">
                                    <div class="text-xs font-semibold uppercase tracking-wide text-indigo-600">{{ $item->campaign?->title }}</div>
                                    <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $item->status === 'approved' ? 'bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200/70' : ($item->status === 'rejected' ? 'bg-red-50 text-red-700 ring-1 ring-red-200/70' : 'bg-amber-50 text-amber-700 ring-1 ring-amber-200/70') }}">{{ $item->statusLabel() }}</span>
                                </div>
                                <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                                    <div>
                                        <div class="text-xl font-bold text-slate-900">{{ $item->full_name }}</div>
                                        <div class="mt-2 space-y-1 text-sm text-slate-600">
                                            <div>Mã đăng ký: <b class="font-mono text-indigo-700">{{ $item->reg_code }}</b></div>
                                            <div>Ngày đăng ký: <b>{{ $item->created_at?->format('d/m/Y H:i') }}</b></div>
                                        </div>
                                    </div>
                                    <img src="{{ route('public.qr', $item->reg_code) }}" alt="Mã QR {{ $item->reg_code }}" class="mx-auto h-24 w-24 rounded-xl border border-slate-200 bg-white p-1.5 shadow-xs sm:mx-0">
                                </div>
                                @if($item->status === 'rejected' && $item->rejection_reason)
                                    <div class="mt-3 rounded-xl border border-red-200 bg-red-50 px-3.5 py-2.5 text-xs text-red-700">
                                        <b>Lý do từ chối:</b> {{ $item->rejection_reason }}
                                    </div>
                                @endif
                                <a href="{{ route('public.individual.pdf', $item->reg_code) }}" class="mt-5 flex items-center justify-center gap-2 rounded-xl bg-slate-900 py-3 text-center text-sm font-semibold text-white transition-colors hover:bg-slate-800">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                                    <span>Tải phiếu PDF</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="mt-6 rounded-xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-800">Không tìm thấy thông tin phù hợp. Bạn vui lòng kiểm tra lại mã đăng ký hoặc số điện thoại.</div>
                @endif
            @endif
        </div>
    </div>
</section>
@endsection
