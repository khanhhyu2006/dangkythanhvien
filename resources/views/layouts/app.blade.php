<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SmartList & DocGen')</title>
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        [x-cloak]{display:none!important}
        body{background:#f6f8fc}
        .glass{background:rgba(255,255,255,.94);box-shadow:0 12px 35px rgba(15,23,42,.08)}
        dialog{margin:auto;max-height:92dvh;overflow-y:auto;width:calc(100% - 1.5rem)}
        dialog::backdrop{background:rgba(15,23,42,.55);backdrop-filter:blur(2px)}
    </style>
</head>
<body class="min-h-screen text-slate-800 pb-10">
    <header class="sticky top-0 z-30 border-b border-slate-200 bg-white/95 backdrop-blur">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-5 sm:py-4">
            <a href="/" class="flex items-center gap-2.5">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-indigo-600 text-lg font-bold text-white sm:h-10 sm:w-10 sm:text-xl">S</span>
                <div>
                    <div class="text-sm font-bold leading-tight sm:text-base">SmartList</div>
                    <div class="text-[11px] text-slate-500 sm:text-xs">&amp; DocGen</div>
                </div>
            </a>
            <nav class="flex flex-wrap items-center gap-1.5 text-xs sm:gap-2 sm:text-sm">
                <a href="/" class="rounded-lg px-2.5 py-2 sm:px-3 {{ request()->routeIs('public.home', 'public.register') ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Đăng ký</a>
                <a href="{{ route('public.lookup') }}" class="rounded-lg px-2.5 py-2 sm:px-3 {{ request()->routeIs('public.lookup') ? 'bg-indigo-50 font-semibold text-indigo-700' : 'text-slate-600 hover:bg-slate-100' }}">Tra cứu</a>
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="rounded-lg bg-indigo-600 px-3 py-2 font-semibold text-white hover:bg-indigo-700 sm:px-4">Quản trị</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-lg border border-slate-200 px-2.5 py-2 text-slate-600 hover:bg-slate-50 sm:px-3">Đăng nhập quản trị</a>
                @endauth
            </nav>
        </div>
    </header>
    <main>@yield('content')</main>
    @include('partials.vn-date-script')
    @stack('scripts')
</body>
</html>
