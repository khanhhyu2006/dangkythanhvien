@extends('layouts.admin')
@section('title','Quản lý chiến dịch')
@section('content')
<div class="mb-7 flex items-center justify-between"><div><p class="text-sm text-slate-500">Tổng quan</p><h1 class="text-3xl font-bold">Chiến dịch đăng ký</h1></div><button onclick="document.getElementById('createCampaign').showModal()" class="rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white">+ Tạo chiến dịch</button></div>
@if($errors->any())<div class="mb-5 rounded-xl bg-red-50 p-4 text-red-700">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
@forelse($campaigns as $campaign)
<article class="rounded-2xl bg-white p-5 shadow-sm">
    <div class="flex items-start justify-between"><span class="rounded-full px-3 py-1 text-xs font-bold {{ $campaign->status==='open'?'bg-emerald-50 text-emerald-700':'bg-slate-100 text-slate-600' }}">{{ $campaign->status }}</span><span class="text-sm text-slate-500">{{ $campaign->registrations_count }} người</span></div>
    <h2 class="mt-4 text-xl font-bold">{{ $campaign->title }}</h2>
    <p class="mt-2 line-clamp-2 text-sm text-slate-500">{{ $campaign->description }}</p>
    <div class="mt-5 grid grid-cols-2 gap-2">
        <a href="{{ route('admin.campaigns.registrations',$campaign) }}" class="rounded-lg border px-3 py-2 text-center text-sm">Danh sách</a>
        <a href="{{ route('public.register',$campaign->slug) }}" target="_blank" class="rounded-lg border px-3 py-2 text-center text-sm">Xem form</a>
    </div>
    <details class="mt-3 rounded-lg border px-3 py-2">
        <summary class="cursor-pointer text-sm font-semibold text-slate-600">Sửa / xóa</summary>
        <form method="POST" action="{{ route('admin.campaigns.update',$campaign) }}" class="mt-3 space-y-2">
            @csrf @method('PATCH')
            <input name="title" value="{{ $campaign->title }}" required class="w-full rounded border px-3 py-2 text-sm">
            <input name="slug" value="{{ $campaign->slug }}" required class="w-full rounded border px-3 py-2 text-sm">
            <input type="number" name="max_slots" value="{{ $campaign->max_slots }}" class="w-full rounded border px-3 py-2 text-sm" placeholder="Giới hạn slot">
            <select name="status" class="w-full rounded border px-3 py-2 text-sm">
                @foreach(['draft'=>'Nháp','open'=>'Mở','closed'=>'Đóng'] as $key=>$label)<option value="{{ $key }}" @selected($campaign->status==$key)>{{ $label }}</option>@endforeach
            </select>
            <button class="w-full rounded bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Lưu thay đổi</button>
        </form>
        <form method="POST" action="{{ route('admin.campaigns.destroy',$campaign) }}" class="mt-2" onsubmit="return confirm('Chuyển chiến dịch vào thùng rác?')">
            @csrf @method('DELETE')
            <button class="w-full rounded border border-red-200 px-3 py-2 text-sm text-red-600">Chuyển vào thùng rác</button>
        </form>
    </details>
</article>
@empty
<div class="col-span-full rounded-2xl border border-dashed bg-white p-12 text-center text-slate-500">Chưa có chiến dịch nào.</div>
@endforelse
</div>
<div class="mt-6">{{ $campaigns->links() }}</div>
<dialog id="createCampaign" class="w-full max-w-xl rounded-2xl p-0"><form method="POST" action="{{ route('admin.campaigns.store') }}" class="p-6">@csrf<div class="flex items-center justify-between"><h2 class="text-xl font-bold">Tạo chiến dịch</h2><button type="button" onclick="this.closest('dialog').close()">✕</button></div><div class="mt-5 space-y-4"><input name="title" required placeholder="Tên chiến dịch" class="w-full rounded-lg border px-4 py-3"><input name="slug" placeholder="Đường dẫn (tự tạo nếu để trống)" class="w-full rounded-lg border px-4 py-3"><textarea name="description" placeholder="Mô tả" class="w-full rounded-lg border px-4 py-3"></textarea><div class="grid grid-cols-2 gap-3"><input type="number" name="max_slots" placeholder="Giới hạn số lượng" class="rounded-lg border px-4 py-3"><select name="status" class="rounded-lg border px-4 py-3"><option value="open">Mở đăng ký</option><option value="draft">Nháp</option><option value="closed">Đóng</option></select></div><div class="grid grid-cols-2 gap-3"><input type="datetime-local" name="start_at" class="rounded-lg border px-3 py-3"><input type="datetime-local" name="end_at" class="rounded-lg border px-3 py-3"></div></div><button class="mt-5 w-full rounded-xl bg-indigo-600 py-3 font-bold text-white">Tạo chiến dịch</button></form></dialog>
@endsection
