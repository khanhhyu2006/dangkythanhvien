@extends('layouts.app')
@section('title', 'Đăng ký - '.$campaign->title)
@section('content')
<section class="mx-auto max-w-2xl px-5 py-10">
    <div class="glass rounded-3xl p-6 md:p-9">
        <p class="text-sm font-semibold text-indigo-600">Phiếu đăng ký</p>
        <h1 class="mt-2 text-3xl font-bold">{{ $campaign->title }}</h1>
        @if($campaign->description)<p class="mt-3 text-slate-600">{{ $campaign->description }}</p>@endif
        @if($errors->any())
            <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
            </div>
        @endif
        <form method="POST" action="{{ route('public.register.store', $campaign->slug) }}" class="mt-7 space-y-5">
            @csrf
            <div><label class="mb-2 block text-sm font-semibold">Họ và tên *</label><input name="full_name" value="{{ old('full_name') }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500"></div>
            <div class="grid gap-5 md:grid-cols-2">
                <div><label class="mb-2 block text-sm font-semibold">Số điện thoại *</label><input name="phone" value="{{ old('phone') }}" required class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500"></div>
                <div><label class="mb-2 block text-sm font-semibold">Email</label><input type="email" name="email" value="{{ old('email') }}" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500"></div>
            </div>
            <div><label class="mb-2 block text-sm font-semibold">Ghi chú</label><textarea name="note" rows="3" class="w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500">{{ old('note') }}</textarea></div>
            <button class="w-full rounded-xl bg-indigo-600 px-5 py-4 font-bold text-white">Gửi đăng ký</button>
        </form>
    </div>
</section>
@endsection
