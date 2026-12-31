@extends('layouts.app')
@section('title', 'Tra cứu đăng ký')
@section('content')
<section class="mx-auto max-w-2xl px-4 py-7 sm:px-5 sm:py-12">
    <div class="glass rounded-2xl p-5 sm:rounded-3xl sm:p-8">
        <h1 class="text-2xl font-bold">Tra cứu thông tin đăng ký</h1>
        <p class="mt-1.5 text-sm text-slate-500">Nhập mã đăng ký (ví dụ: <b>REG-2026-0001</b>) hoặc số điện thoại đã dùng khi đăng ký.</p>
        <form class="mt-5 flex flex-col gap-2.5 sm:flex-row sm:gap-3" method="GET">
            <input name="ma" value="{{ $query }}" placeholder="Nhập mã hoặc số điện thoại" class="min-w-0 flex-1 rounded-xl border px-4 py-3 text-base outline-none focus:border-indigo-500 sm:text-sm">
            <button class="rounded-xl bg-indigo-600 px-6 py-3 font-semibold text-white hover:bg-indigo-700">Tìm</button>
        </form>
        @if($query !== '')
            @if($registrations->isNotEmpty())
                <div class="mt-6 space-y-4">
                    @foreach($registrations as $item)
                        <div class="rounded-2xl border bg-white p-5">
                            <div class="flex items-start justify-between gap-3">
                                <div class="text-sm text-slate-500">{{ $item->campaign?->title }}</div>
                                <span class="whitespace-nowrap rounded-full px-3 py-1 text-xs font-semibold {{ $item->status === 'approved' ? 'bg-emerald-50 text-emerald-700' : ($item->status === 'rejected' ? 'bg-red-50 text-red-700' : 'bg-amber-50 text-amber-700') }}">{{ $item->statusLabel() }}</span>
                            </div>
                            <div class="mt-4 flex flex-wrap items-center justify-between gap-4">
                                <div>
                                    <div class="text-xl font-bold">{{ $item->full_name }}</div>
                                    <div class="mt-2 space-y-1 text-sm text-slate-600">
                                        <div>Mã đăng ký: <b class="text-indigo-700">{{ $item->reg_code }}</b></div>
                                        <div>Ngày đăng ký: <b>{{ $item->created_at?->format('d/m/Y H:i') }}</b></div>
                                    </div>
                                </div>
                                <img src="{{ route('public.qr', $item->reg_code) }}" alt="Mã QR {{ $item->reg_code }}" class="mx-auto h-24 w-24 rounded-lg border bg-white p-1 sm:mx-0">
                            </div>
                            @if($item->status === 'rejected' && $item->rejection_reason)
                                <div class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
                                    <b>Lý do từ chối:</b> {{ $item->rejection_reason }}
                                </div>
                            @endif
                            <a href="{{ route('public.individual.pdf', $item->reg_code) }}" class="mt-5 block rounded-xl bg-slate-900 py-3 text-center text-sm font-semibold text-white hover:bg-slate-800">Tải phiếu PDF</a>
                        </div>
                    @endforeach
                </div>
            @else
                <div class="mt-6 rounded-xl bg-amber-50 p-5 text-sm text-amber-800">Không tìm thấy thông tin phù hợp. Bạn vui lòng kiểm tra lại mã đăng ký hoặc số điện thoại.</div>
            @endif
        @endif
    </div>
</section>
@endsection
