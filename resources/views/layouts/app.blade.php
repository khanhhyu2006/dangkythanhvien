<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SmartList & DocGen')</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Be+Vietnam+Pro:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if(file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    @else
        <script src="https://cdn.tailwindcss.com"></script>
    @endif
    <style>
        [x-cloak]{display:none!important}
        body{font-family:'Be Vietnam Pro',system-ui,-apple-system,sans-serif;background:radial-gradient(circle at top left,#eef2ff 0%,#f8fafc 45%,#f1f5f9 100%)}
        button,[role="button"],a{cursor:pointer}
        .glass{background:rgba(255,255,255,.94);box-shadow:0 16px 40px -12px rgba(15,23,42,.10);border:1px solid rgba(226,232,240,.9)}
        dialog{margin:auto;max-height:92dvh;overflow-y:auto;width:calc(100% - 1.5rem);box-shadow:0 25px 50px -12px rgba(15,23,42,.3)}
        dialog::backdrop{background:rgba(15,23,42,.55);backdrop-filter:blur(4px)}
        @media (prefers-reduced-motion:reduce){*{transition-duration:.01ms!important;animation-duration:.01ms!important}}
    </style>
</head>
<body class="min-h-screen pb-12 text-slate-800 antialiased">
    <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/85 backdrop-blur-md">
        <div class="mx-auto flex max-w-7xl flex-wrap items-center justify-between gap-2 px-4 py-3 sm:px-5 sm:py-3.5">
            <a href="/" class="group flex items-center gap-3">
                <span class="grid h-9 w-9 place-items-center rounded-xl bg-gradient-to-br from-indigo-600 to-violet-600 text-white shadow-md shadow-indigo-500/25 transition-transform duration-200 group-hover:scale-105 sm:h-10 sm:w-10">
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                    </svg>
                </span>
                <div>
                    <div class="text-sm font-extrabold tracking-tight text-slate-900 sm:text-base">SmartList</div>
                    <div class="text-[11px] font-medium text-slate-500 sm:text-xs">Đăng ký &amp; Check-in QR</div>
                </div>
            </a>
            <nav class="flex flex-wrap items-center gap-1.5 text-xs sm:gap-2 sm:text-sm">
                <a href="/" class="rounded-xl px-3 py-2 transition-colors duration-200 {{ request()->routeIs('public.home', 'public.register') ? 'bg-indigo-50 font-semibold text-indigo-700 ring-1 ring-indigo-200/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">Đăng ký</a>
                <a href="{{ route('public.lookup') }}" class="rounded-xl px-3 py-2 transition-colors duration-200 {{ request()->routeIs('public.lookup') ? 'bg-indigo-50 font-semibold text-indigo-700 ring-1 ring-indigo-200/70' : 'text-slate-600 hover:bg-slate-100 hover:text-slate-900' }}">Tra cứu</a>
                @auth
                    <a href="{{ route('admin.dashboard') }}" class="rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-3.5 py-2 font-semibold text-white shadow-sm shadow-indigo-500/25 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700 sm:px-4">Quản trị</a>
                @else
                    <a href="{{ route('login') }}" class="rounded-xl border border-slate-200 bg-white px-3 py-2 font-medium text-slate-700 shadow-xs transition-colors duration-200 hover:bg-slate-50 sm:px-3.5">Đăng nhập quản trị</a>
                @endauth
            </nav>
        </div>
    </header>
    <main>@yield('content')</main>
    @include('partials.vn-date-script')
    @stack('scripts')
</body>
</html>
