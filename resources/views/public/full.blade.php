@extends('layouts.app')
@section('title', 'Đã đủ số lượng')
@section('content')
<section class="mx-auto max-w-xl px-5 py-16 text-center">
    <div class="glass rounded-3xl p-10"><div class="text-5xl">⏳</div><h1 class="mt-4 text-2xl font-bold">Đợt đăng ký đã đủ số lượng</h1><p class="mt-2 text-slate-600">{{ $campaign->title }}</p></div>
</section>
@endsection
