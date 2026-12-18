@extends('layouts.app')
@section('title', 'Xác nhận đăng ký')
@section('content')
<section class="mx-auto max-w-xl px-5 py-12">
    <div class="glass rounded-3xl p-8 text-center">
        <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-100 text-3xl text-emerald-600">✓</div>
        <h1 class="mt-5 text-2xl font-bold">Đăng ký thành công</h1>
        <p class="mt-2 text-slate-600">{{ $campaign->title }}</p>
        <div class="my-6 rounded-xl bg-slate-50 p-4">
            <div class="text-xs uppercase text-slate-500">Mã tra cứu</div>
            <div class="mt-1 text-2xl font-bold text-indigo-700">{{ $registration->reg_code }}</div>
        </div>
        <div class="mx-auto w-fit rounded-xl border bg-white p-3">{!! $qr !!}</div>
        <div class="mt-6 flex gap-3">
            <a href="{{ route('public.lookup', ['ma'=>$registration->reg_code]) }}" class="flex-1 rounded-xl border px-4 py-3">Tra cứu</a>
            <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="flex-1 rounded-xl bg-indigo-600 px-4 py-3 text-white">Tải phiếu PDF</a>
        </div>
    </div>
</section>
@endsection
