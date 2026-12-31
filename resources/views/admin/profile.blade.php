@extends('layouts.admin')
@section('title', 'Tài khoản & đổi mật khẩu')
@section('content')
<div class="mb-7">
    <p class="text-sm text-slate-500">Cá nhân</p>
    <h1 class="text-3xl font-bold">Thông tin tài khoản</h1>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid gap-6 md:grid-cols-2">
    <form method="POST" action="{{ route('admin.profile.update') }}" class="rounded-2xl bg-white p-6 shadow-sm">
        @csrf @method('PATCH')
        <h2 class="text-lg font-bold">Cập nhật hồ sơ</h2>
        <div class="mt-4 space-y-4">
            <div>
                <label class="mb-1 block text-sm font-semibold">Họ và tên</label>
                <input name="name" value="{{ old('name', $user->name) }}" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Email</label>
                <input type="email" name="email" value="{{ old('email', $user->email) }}" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Vai trò</label>
                <input value="{{ $user->roleLabel() }}" disabled class="w-full rounded-lg border bg-slate-50 px-3 py-2.5 text-sm text-slate-500">
            </div>
        </div>
        <button class="mt-5 rounded-xl bg-indigo-600 px-5 py-2.5 text-sm font-semibold text-white">Lưu thông tin</button>
    </form>

    <form method="POST" action="{{ route('admin.profile.password') }}" class="rounded-2xl bg-white p-6 shadow-sm">
        @csrf @method('PATCH')
        <h2 class="text-lg font-bold">Đổi mật khẩu</h2>
        <div class="mt-4 space-y-4">
            <div>
                <label class="mb-1 block text-sm font-semibold">Mật khẩu hiện tại</label>
                <input type="password" name="current_password" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Mật khẩu mới</label>
                <input type="password" name="password" required minlength="6" class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-sm font-semibold">Xác nhận mật khẩu mới</label>
                <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
        </div>
        <button class="mt-5 rounded-xl bg-slate-900 px-5 py-2.5 text-sm font-semibold text-white">Đổi mật khẩu</button>
    </form>
</div>
@endsection
