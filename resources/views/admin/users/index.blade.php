@extends('layouts.admin')
@section('title', 'Quản lý tài khoản')
@section('content')
<div class="mb-7 flex flex-wrap items-center justify-between gap-3">
    <div>
        <p class="text-sm text-slate-500">Phân quyền hệ thống</p>
        <h1 class="text-3xl font-bold">Tài khoản quản trị</h1>
    </div>
</div>

@if($errors->any())
    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
        @foreach($errors->all() as $error)
            <div>{{ $error }}</div>
        @endforeach
    </div>
@endif

<div class="grid gap-6 lg:grid-cols-3">
    <form method="POST" action="{{ route('admin.users.store') }}" class="h-fit rounded-2xl bg-white p-6 shadow-sm">
        @csrf
        <h2 class="text-lg font-bold">Thêm tài khoản mới</h2>
        <div class="mt-4 space-y-3">
            <div>
                <label class="mb-1 block text-xs font-semibold">Họ và tên *</label>
                <input name="name" value="{{ old('name') }}" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Email *</label>
                <input type="email" name="email" value="{{ old('email') }}" required class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Vai trò *</label>
                <select name="role" class="w-full rounded-lg border px-3 py-2.5 text-sm">
                    <option value="editor" @selected(old('role') === 'editor')>Biên tập viên</option>
                    <option value="super_admin" @selected(old('role') === 'super_admin')>Quản trị cao nhất</option>
                </select>
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Mật khẩu *</label>
                <input type="password" name="password" required minlength="6" class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
            <div>
                <label class="mb-1 block text-xs font-semibold">Xác nhận mật khẩu *</label>
                <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-lg border px-3 py-2.5 text-sm">
            </div>
        </div>
        <button class="mt-5 w-full rounded-xl bg-indigo-600 py-2.5 text-sm font-semibold text-white">Tạo tài khoản</button>
    </form>

    <div class="space-y-4 lg:col-span-2">
        @foreach($users as $user)
            <div class="rounded-2xl bg-white p-5 shadow-sm">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div class="font-bold">{{ $user->name }}</div>
                        <div class="text-sm text-slate-500">{{ $user->email }}</div>
                    </div>
                    <span class="rounded-full px-3 py-1 text-xs font-semibold {{ $user->isSuperAdmin() ? 'bg-indigo-50 text-indigo-700' : 'bg-slate-100 text-slate-700' }}">{{ $user->roleLabel() }}</span>
                </div>
                <details class="mt-4 rounded-lg border p-3">
                    <summary class="cursor-pointer text-sm font-semibold text-indigo-600">Sửa / xóa tài khoản</summary>
                    <form method="POST" action="{{ route('admin.users.update', $user) }}" class="mt-3 grid gap-3 md:grid-cols-2">
                        @csrf @method('PATCH')
                        <input name="name" value="{{ $user->name }}" required class="rounded border px-3 py-2 text-sm" placeholder="Họ và tên">
                        <input type="email" name="email" value="{{ $user->email }}" required class="rounded border px-3 py-2 text-sm" placeholder="Email">
                        <select name="role" class="rounded border px-3 py-2 text-sm md:col-span-2">
                            <option value="editor" @selected($user->role === 'editor')>Biên tập viên</option>
                            <option value="super_admin" @selected($user->role === 'super_admin')>Quản trị cao nhất</option>
                        </select>
                        <input type="password" name="password" minlength="6" class="rounded border px-3 py-2 text-sm" placeholder="Mật khẩu mới (để trống nếu giữ nguyên)">
                        <input type="password" name="password_confirmation" minlength="6" class="rounded border px-3 py-2 text-sm" placeholder="Xác nhận mật khẩu mới">
                        <button class="rounded bg-indigo-600 px-3 py-2 text-sm font-semibold text-white md:col-span-2">Lưu thay đổi</button>
                    </form>
                    @if($user->id !== auth()->id())
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="mt-2" onsubmit="return confirm('Xóa tài khoản này?')">
                            @csrf @method('DELETE')
                            <button class="w-full rounded border border-red-200 px-3 py-2 text-sm text-red-600">Xóa tài khoản</button>
                        </form>
                    @endif
                </details>
            </div>
        @endforeach
        <div>{{ $users->links() }}</div>
    </div>
</div>
@endsection
