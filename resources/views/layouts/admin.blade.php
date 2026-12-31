<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title','Quản trị - SmartList')</title>
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        dialog{margin:auto;max-height:92dvh;overflow-y:auto;width:calc(100% - 1.5rem)}
        dialog::backdrop{background:rgba(15,23,42,.55);backdrop-filter:blur(2px)}
    </style>
</head>
<body class="bg-slate-100 text-slate-800">
<div class="min-h-screen lg:flex">
    <aside class="sticky top-0 z-30 bg-slate-950 px-4 py-3.5 text-white lg:static lg:w-64 lg:shrink-0 lg:px-5 lg:py-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-500 font-bold lg:h-10 lg:w-10">S</span>
                <div>
                    <b class="block leading-tight">SmartList</b>
                    <span class="text-[11px] text-slate-400 lg:text-xs">Quản trị hệ thống</span>
                </div>
            </a>
            <button type="button" onclick="document.getElementById('adminSidebarMenu').classList.toggle('hidden')" class="rounded-lg border border-slate-700 px-3 py-1.5 text-sm font-medium lg:hidden">Menu ☰</button>
        </div>
        <div id="adminSidebarMenu" class="mt-4 hidden max-h-[80dvh] overflow-y-auto lg:mt-5 lg:block lg:max-h-none">
            @auth
                <div class="rounded-xl bg-slate-900 px-3 py-3 text-xs">
                    <div class="font-semibold text-white">{{ auth()->user()->name }}</div>
                    <div class="mt-0.5 text-slate-400">{{ auth()->user()->roleLabel() }}</div>
                </div>
            @endauth
            @php
                $navClass = fn (bool $active): string => $active
                    ? 'block rounded-lg bg-indigo-600 px-3 py-2.5 font-semibold text-white'
                    : 'block rounded-lg px-3 py-2.5 text-slate-300 hover:bg-slate-800 hover:text-white';
            @endphp
            <nav class="mt-4 space-y-1 text-sm lg:mt-6 lg:space-y-1.5">
                <a href="{{ route('admin.dashboard') }}" class="{{ $navClass(request()->routeIs('admin.dashboard')) }}">Tổng quan</a>
                <a href="{{ route('admin.campaigns.index') }}" class="{{ $navClass(request()->routeIs('admin.campaigns.index', 'admin.campaigns.registrations', 'admin.campaigns.checkin', 'admin.campaigns.report', 'admin.registrations.*')) }}">Chiến dịch</a>
                <a href="{{ route('admin.templates.index') }}" class="{{ $navClass(request()->routeIs('admin.templates.*')) }}">Mẫu tài liệu</a>
                <a href="{{ route('admin.export-logs') }}" class="{{ $navClass(request()->routeIs('admin.export-logs')) }}">Lịch sử xuất file</a>
                <a href="{{ route('admin.mail-settings.edit') }}" class="{{ $navClass(request()->routeIs('admin.mail-settings.*')) }}">Cài đặt Gmail &amp; Email</a>
                <a href="{{ route('admin.campaigns.trash') }}" class="{{ $navClass(request()->routeIs('admin.campaigns.trash')) }}">Thùng rác chiến dịch</a>
                @if(auth()->user()?->isSuperAdmin())
                    <a href="{{ route('admin.users.index') }}" class="{{ $navClass(request()->routeIs('admin.users.*')) }}">Tài khoản quản trị</a>
                @endif
                <a href="{{ route('admin.profile.edit') }}" class="{{ $navClass(request()->routeIs('admin.profile.*')) }}">Đổi mật khẩu</a>
                <a href="{{ route('public.home') }}" class="block rounded-lg px-3 py-2.5 text-slate-400 hover:bg-slate-800 hover:text-white">Xem trang công khai ↗</a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-6 lg:mt-8">
                @csrf
                <button class="w-full rounded-lg border border-slate-700 px-3 py-2.5 text-left text-sm text-slate-300 hover:bg-slate-800">Đăng xuất</button>
            </form>
        </div>
    </aside>
    <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
        @if(session('success'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>
        @endif
        @if(session('error'))
            <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif
        @yield('content')
    </main>
</div>
</body>
@include('partials.vn-date-script')
@stack('scripts')
</html>
