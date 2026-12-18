@extends('layouts.app')
@section('title', 'Tra cứu đăng ký')
@section('content')
<section class="mx-auto max-w-xl px-5 py-12">
    <div class="glass rounded-3xl p-8">
        <h1 class="text-2xl font-bold">Tra cứu thông tin đăng ký</h1>
        <form class="mt-5 flex gap-3" method="GET">
            <input name="ma" value="{{ $query }}" placeholder="Nhập mã hoặc số điện thoại" class="min-w-0 flex-1 rounded-xl border px-4 py-3">
            <button class="rounded-xl bg-indigo-600 px-5 text-white">Tìm</button>
        </form>
        @if($query !== '')
            @if($registration)
                <div class="mt-6 rounded-xl border p-5">
                    <div class="text-sm text-slate-500">{{ $registration->campaign->title }}</div>
                    <div class="mt-2 text-xl font-bold">{{ $registration->full_name }}</div>
                    <div class="mt-3 grid grid-cols-2 gap-3 text-sm"><span>Mã: <b>{{ $registration->reg_code }}</b></span><span>Trạng thái: <b>{{ $registration->status }}</b></span></div>
                    <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="mt-5 block rounded-lg bg-slate-900 py-3 text-center text-white">Tải phiếu PDF</a>
                </div>
            @else
                <div class="mt-6 rounded-xl bg-amber-50 p-5 text-amber-800">Không tìm thấy thông tin phù hợp.</div>
            @endif
        @endif
    </div>
</section>
@endsection
