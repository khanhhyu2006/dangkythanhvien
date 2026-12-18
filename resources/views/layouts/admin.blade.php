<!doctype html>
<html lang="vi"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>@yield('title','Quản trị - SmartList')</title><script src="https://cdn.tailwindcss.com"></script></head>
<body class="bg-slate-100 text-slate-800">
<div class="min-h-screen lg:flex">
    <aside class="bg-slate-950 px-5 py-6 text-white lg:w-64">
        <a href="/" class="flex items-center gap-3"><span class="grid h-10 w-10 place-items-center rounded-xl bg-indigo-500 font-bold">S</span><b>SmartList</b></a>
        <nav class="mt-8 space-y-2 text-sm">
            <a href="{{ route('admin.campaigns.index') }}" class="block rounded-lg px-3 py-3 hover:bg-slate-800">Chiến dịch</a>
            <a href="{{ route('admin.templates.index') }}" class="block rounded-lg px-3 py-3 hover:bg-slate-800">Mẫu tài liệu</a>
            <a href="{{ route('admin.export-logs') }}" class="block rounded-lg px-3 py-3 hover:bg-slate-800">Lịch sử xuất file</a>
            <a href="{{ route('admin.campaigns.trash') }}" class="block rounded-lg px-3 py-3 hover:bg-slate-800">Thùng rác chiến dịch</a>
            <a href="{{ route('public.home') }}" class="block rounded-lg px-3 py-3 hover:bg-slate-800">Xem trang công khai</a>
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="mt-8">@csrf<button class="w-full rounded-lg border border-slate-700 px-3 py-3 text-left text-slate-300">Đăng xuất</button></form>
    </aside>
    <main class="min-w-0 flex-1 p-5 lg:p-8">@if(session('success'))<div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</div>@endif @yield('content')</main>
</div>
</body></html>
