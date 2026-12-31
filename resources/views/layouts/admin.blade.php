<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>@yield('title','Quản trị - SmartList')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        body{font-family:'Be Vietnam Pro',system-ui,-apple-system,sans-serif}
        button,[role="button"],a{cursor:pointer}
        dialog{margin:auto;max-height:92dvh;overflow-y:auto;width:calc(100% - 1.5rem);box-shadow:0 25px 50px -12px rgba(15,23,42,.35)}
        dialog::backdrop{background:rgba(15,23,42,.55);backdrop-filter:blur(4px)}
        @media (prefers-reduced-motion:reduce){*{transition-duration:.01ms!important;animation-duration:.01ms!important}}
    </style>
</head>
<body class="bg-slate-100/90 text-slate-800 antialiased">
<div class="min-h-screen lg:flex">
    <aside class="sticky top-0 z-30 border-b border-slate-800/80 bg-slate-950 px-4 py-3.5 text-white lg:static lg:w-68 lg:shrink-0 lg:border-b-0 lg:border-r lg:px-5 lg:py-6">
        <div class="flex items-center justify-between">
            <a href="{{ route('admin.dashboard') }}" class="group flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-indigo-500 to-violet-600 text-white shadow-md shadow-indigo-500/25 transition-transform duration-200 group-hover:scale-105 lg:h-10 lg:w-10">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </span>
                <div>
                    <b class="block text-sm font-extrabold tracking-tight leading-tight lg:text-base">SmartList</b>
                    <span class="text-[11px] text-slate-400 lg:text-xs">Quản trị hệ thống</span>
                </div>
            </a>
            <button type="button" onclick="document.getElementById('adminSidebarMenu').classList.toggle('hidden')" class="inline-flex items-center gap-1.5 rounded-xl border border-slate-700/80 bg-slate-900 px-3 py-1.5 text-sm font-medium text-slate-200 transition-colors hover:bg-slate-800 lg:hidden">
                <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
                <span>Menu</span>
            </button>
        </div>
        <div id="adminSidebarMenu" class="mt-4 hidden max-h-[80dvh] overflow-y-auto lg:mt-5 lg:block lg:max-h-none">
            @auth
                <div class="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/90 px-3 py-2.5 text-xs">
                    <span class="grid h-8 w-8 shrink-0 place-items-center rounded-lg bg-indigo-500/20 font-bold text-indigo-300">
                        {{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}
                    </span>
                    <div class="min-w-0">
                        <div class="truncate font-semibold text-white">{{ auth()->user()->name }}</div>
                        <div class="mt-0.5 text-[11px] text-slate-400">{{ auth()->user()->roleLabel() }}</div>
                    </div>
                </div>
            @endauth
            @php
                $navClass = fn (bool $active): string => $active
                    ? 'flex items-center gap-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-3 py-2.5 font-semibold text-white shadow-md shadow-indigo-950/40 transition-all duration-200'
                    : 'flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-slate-300 transition-colors duration-200 hover:bg-slate-800/80 hover:text-white';
                $systemMenuOpen = request()->routeIs('admin.export-logs', 'admin.campaigns.trash', 'admin.users.*', 'admin.profile.*');
            @endphp
            <nav class="mt-4 space-y-1 text-sm lg:mt-6 lg:space-y-1.5">
                <div class="px-3 pb-1 text-[11px] font-semibold uppercase tracking-wider text-slate-500">Chính</div>
                <a href="{{ route('admin.dashboard') }}" class="{{ $navClass(request()->routeIs('admin.dashboard')) }}">
                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" /></svg>
                    <span>Tổng quan</span>
                </a>
                <a href="{{ route('admin.campaigns.index') }}" class="{{ $navClass(request()->routeIs('admin.campaigns.index', 'admin.campaigns.registrations', 'admin.campaigns.checkin', 'admin.campaigns.report', 'admin.registrations.*')) }}">
                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" /></svg>
                    <span>Chiến dịch</span>
                </a>
                <a href="{{ route('admin.templates.index') }}" class="{{ $navClass(request()->routeIs('admin.templates.*')) }}">
                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" /></svg>
                    <span>Mẫu tài liệu</span>
                </a>
                <a href="{{ route('admin.mail-settings.edit') }}" class="{{ $navClass(request()->routeIs('admin.mail-settings.*')) }}">
                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" /></svg>
                    <span>Cài đặt Gmail &amp; Email</span>
                </a>

                <details @if($systemMenuOpen) open @endif class="pt-3">
                    <summary class="cursor-pointer list-none px-3 py-1.5 text-[11px] font-semibold uppercase tracking-wider text-slate-400 hover:text-slate-200">
                        Hệ thống &amp; Tài khoản ▾
                    </summary>
                    <div class="mt-1 space-y-1">
                        <a href="{{ route('admin.export-logs') }}" class="{{ $navClass(request()->routeIs('admin.export-logs')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                            <span>Lịch sử xuất file</span>
                        </a>
                        <a href="{{ route('admin.campaigns.trash') }}" class="{{ $navClass(request()->routeIs('admin.campaigns.trash')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16" /></svg>
                            <span>Thùng rác chiến dịch</span>
                        </a>
                        @if(auth()->user()?->isSuperAdmin())
                            <a href="{{ route('admin.users.index') }}" class="{{ $navClass(request()->routeIs('admin.users.*')) }}">
                                <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" /></svg>
                                <span>Tài khoản quản trị</span>
                            </a>
                        @endif
                        <a href="{{ route('admin.profile.edit') }}" class="{{ $navClass(request()->routeIs('admin.profile.*')) }}">
                            <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" /></svg>
                            <span>Đổi mật khẩu</span>
                        </a>
                    </div>
                </details>

                <a href="{{ route('public.home') }}" class="mt-2 flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-slate-400 transition-colors duration-200 hover:bg-slate-800/80 hover:text-white">
                    <svg class="h-4 w-4 shrink-0 opacity-85" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14" /></svg>
                    <span>Xem trang công khai</span>
                </a>
            </nav>
            <form method="POST" action="{{ route('logout') }}" class="mt-6 lg:mt-8">
                @csrf
                <button class="flex w-full items-center gap-2.5 rounded-xl border border-slate-800 bg-slate-900/60 px-3 py-2.5 text-left text-sm text-slate-300 transition-colors duration-200 hover:bg-slate-800 hover:text-white">
                    <svg class="h-4 w-4 shrink-0 opacity-80" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" /></svg>
                    <span>Đăng xuất</span>
                </button>
            </form>
        </div>
    </aside>
    <main class="min-w-0 flex-1 p-4 sm:p-6 lg:p-8">
        @if(session('success'))
            <div class="mb-5 flex items-center gap-2.5 rounded-2xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>{{ session('success') }}</span>
            </div>
        @endif
        @if(session('error'))
            <div class="mb-5 flex items-center gap-2.5 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-medium text-red-800 shadow-xs">
                <svg class="h-5 w-5 shrink-0 text-red-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" /></svg>
                <span>{{ session('error') }}</span>
            </div>
        @endif
        @yield('content')
    </main>
</div>
</body>
@include('partials.vn-date-script')
@stack('scripts')
</html>
