<!doctype html>
<html lang="vi">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'SmartList & DocGen')</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        [x-cloak]{display:none!important}
        body{background:#f6f8fc}
        .glass{background:rgba(255,255,255,.92);box-shadow:0 12px 35px rgba(15,23,42,.08)}
    </style>
</head>
<body class="text-slate-800">
    <header class="border-b border-slate-200 bg-white">
        <div class="mx-auto flex max-w-7xl items-center justify-between px-5 py-4">
            <a href="/" class="flex items-center gap-3">
                <span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-600 text-xl font-bold text-white">S</span>
                <div><div class="font-bold">SmartList</div><div class="text-xs text-slate-500">& DocGen</div></div>
            </a>
            <nav class="flex items-center gap-2 text-sm">
                <a href="/" class="rounded-lg px-3 py-2 font-semibold text-indigo-600 hover:bg-indigo-50">Đăng ký sự kiện</a>
                <a href="{{ route('public.lookup') }}" class="rounded-lg px-3 py-2 hover:bg-slate-100">Tra cứu</a>
                @auth
                    <a href="{{ route('admin.campaigns.index') }}" class="rounded-lg bg-indigo-600 px-4 py-2 text-white">Quản trị</a>
                @endauth
            </nav>
        </div>
    </header>
    <main>@yield('content')</main>
</body>
</html>
