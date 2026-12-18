@extends('layouts.app')
@section('title', 'Đăng nhập quản trị')
@section('content')
<section class="mx-auto max-w-md px-5 py-16">
    <div class="glass rounded-3xl p-8">
        <h1 class="text-2xl font-bold">Đăng nhập quản trị</h1>
        @if($errors->any())<div class="mt-4 rounded-xl bg-red-50 p-3 text-sm text-red-700">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login.post') }}" class="mt-6 space-y-4">
            @csrf
            <div><label class="mb-2 block text-sm font-semibold">Email</label><input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-xl border px-4 py-3"></div>
            <div><label class="mb-2 block text-sm font-semibold">Mật khẩu</label><input type="password" name="password" required class="w-full rounded-xl border px-4 py-3"></div>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remember" value="1"> Ghi nhớ đăng nhập</label>
            <button class="w-full rounded-xl bg-indigo-600 py-3 font-bold text-white">Đăng nhập</button>
        </form>
    </div>
</section>
@endsection
