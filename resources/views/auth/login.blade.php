@extends('layouts.app')
@section('title', 'Đăng nhập quản trị')
@section('content')
<section class="mx-auto max-w-md px-4 py-12 sm:px-5 sm:py-16">
    <div class="glass overflow-hidden rounded-3xl">
        <div class="h-1.5 w-full bg-gradient-to-r from-indigo-600 via-violet-600 to-sky-500"></div>
        <div class="p-6 sm:p-8">
            <div class="mx-auto mb-4 grid h-12 w-12 place-items-center rounded-2xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/25">
                <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                </svg>
            </div>
            <h1 class="text-center text-2xl font-extrabold tracking-tight text-slate-900">Đăng nhập quản trị</h1>
            <p class="mt-1 text-center text-xs text-slate-500">Cổng truy cập nội bộ dành riêng cho quản trị viên</p>

            @if($errors->any())
                <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-3.5 text-sm text-red-700">{{ $errors->first() }}</div>
            @endif

            <form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-4">
                @csrf
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Email</label>
                    <input type="email" name="email" value="{{ old('email') }}" required autocomplete="email" placeholder="admin@example.com" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base outline-none transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 sm:text-sm">
                </div>
                <div>
                    <label class="mb-1.5 block text-sm font-semibold text-slate-700">Mật khẩu</label>
                    <input type="password" name="password" required autocomplete="current-password" placeholder="••••••••" class="w-full rounded-xl border border-slate-300 bg-white px-4 py-3 text-base outline-none transition-all focus:border-indigo-500 focus:ring-4 focus:ring-indigo-500/10 sm:text-sm">
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                    Ghi nhớ đăng nhập
                </label>
                <button class="w-full rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 py-3.5 font-bold text-white shadow-md shadow-indigo-500/25 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">Đăng nhập</button>
            </form>
        </div>
    </div>
</section>
@endsection
