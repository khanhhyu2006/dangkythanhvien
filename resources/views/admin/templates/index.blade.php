@extends('layouts.admin')
@section('title','Mẫu tài liệu')
@section('content')
<div class="mb-7 flex items-center justify-between"><div><p class="text-sm text-slate-500">Thiết kế tài liệu</p><h1 class="text-3xl font-bold">Mẫu tài liệu động</h1></div><button onclick="document.getElementById('templateEditor').showModal()" class="rounded-xl bg-indigo-600 px-5 py-3 font-semibold text-white">+ Tạo mẫu</button></div>
<div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
@forelse($templates as $template)
<article class="rounded-2xl bg-white p-5 shadow-sm">
    <div class="flex items-center justify-between"><span class="rounded-full bg-slate-100 px-3 py-1 text-xs">{{ $template->type }}</span><span class="text-xs text-slate-500">{{ $template->page_size }} · {{ $template->orientation }}</span></div>
    <h2 class="mt-4 text-lg font-bold">{{ $template->name }}</h2>
    <div class="mt-5 rounded-lg border bg-slate-50 p-3 text-xs text-slate-500">{{ Str::limit(strip_tags($template->content_html),110) }}</div>
    <details class="mt-4 rounded-lg border p-3">
        <summary class="cursor-pointer text-sm font-semibold text-indigo-600">Sửa mẫu & merge tags</summary>
        <form method="POST" action="{{ route('admin.templates.update',$template) }}" class="mt-3 space-y-2">
            @csrf @method('PATCH')
            <input name="name" value="{{ $template->name }}" required class="w-full rounded border px-3 py-2 text-sm">
            <select name="type" class="w-full rounded border px-3 py-2 text-sm"><option value="list" @selected($template->type==='list')>Danh sách tổng</option><option value="individual" @selected($template->type==='individual')>Từng cá nhân</option></select>
            <div class="grid grid-cols-2 gap-2"><select name="page_size" class="rounded border px-3 py-2 text-sm"><option @selected($template->page_size==='A4')>A4</option><option @selected($template->page_size==='A5')>A5</option></select><select name="orientation" class="rounded border px-3 py-2 text-sm"><option value="portrait" @selected($template->orientation==='portrait')>Dọc</option><option value="landscape" @selected($template->orientation==='landscape')>Ngang</option></select></div>
            <textarea name="content_html" required rows="8" class="w-full rounded border px-3 py-2 font-mono text-xs">{{ $template->content_html }}</textarea>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1" @checked($template->is_default)> Mẫu mặc định</label>
            <button class="w-full rounded bg-indigo-600 px-3 py-2 text-sm font-semibold text-white">Lưu mẫu</button>
        </form>
    </details>
    <form method="POST" action="{{ route('admin.templates.destroy',$template) }}" class="mt-4" onsubmit="return confirm('Xóa mẫu này?')">@csrf @method('DELETE')<button class="text-sm text-red-600">Xóa mẫu</button></form>
</article>
@empty
<div class="col-span-full rounded-2xl border border-dashed bg-white p-12 text-center text-slate-500">Chưa có mẫu tài liệu.</div>
@endforelse
</div>
<dialog id="templateEditor" class="w-full max-w-5xl rounded-2xl p-0"><form method="POST" action="{{ route('admin.templates.store') }}" class="p-6">@csrf<div class="flex items-center justify-between"><h2 class="text-xl font-bold">Soạn thảo mẫu</h2><button type="button" onclick="this.closest('dialog').close()">✕</button></div><div class="mt-5 grid gap-5 lg:grid-cols-4"><div class="lg:col-span-1 space-y-3"><input name="name" required placeholder="Tên mẫu" class="w-full rounded-lg border px-3 py-3"><select name="type" class="w-full rounded-lg border px-3 py-3"><option value="list">Danh sách tổng</option><option value="individual">Từng cá nhân</option></select><select name="page_size" class="w-full rounded-lg border px-3 py-3"><option>A4</option><option>A5</option></select><select name="orientation" class="w-full rounded-lg border px-3 py-3"><option value="portrait">Khổ dọc</option><option value="landscape">Khổ ngang</option></select><label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_default" value="1"> Mẫu mặc định</label><div class="rounded-lg bg-slate-50 p-3 text-xs"><b>Chèn biến</b><div class="mt-2 flex flex-wrap gap-2"><button type="button" onclick="insertTag('@{{ten_dot_dang_ky}}')" class="rounded border px-2 py-1">@{{ten_dot_dang_ky}}</button><button type="button" onclick="insertTag('@{{ngay_xuat}}')" class="rounded border px-2 py-1">@{{ngay_xuat}}</button><button type="button" onclick="insertTag('@{{tong_so_luong}}')" class="rounded border px-2 py-1">@{{tong_so_luong}}</button><button type="button" onclick="insertTag('@{{bang_danh_sach}}')" class="rounded border px-2 py-1">@{{bang_danh_sach}}</button></div></div></div><div class="lg:col-span-3"><div class="rounded-t-lg border bg-slate-50 p-2"><button type="button" onclick="formatDoc('bold')" class="rounded px-3 py-1 font-bold">B</button><button type="button" onclick="formatDoc('italic')" class="rounded px-3 py-1 italic">I</button><button type="button" onclick="formatDoc('insertUnorderedList')" class="rounded px-3 py-1">Danh sách</button></div><div id="editor" contenteditable="true" class="min-h-96 rounded-b-lg border border-t-0 p-5 outline-none"><h1 style="text-align:center">@{{ten_dot_dang_ky}}</h1><p style="text-align:center">Ngày xuất: @{{ngay_xuat}}</p>@{{bang_danh_sach}}</div><textarea id="content_html" name="content_html" hidden></textarea></div></div><button onclick="document.getElementById('content_html').value=document.getElementById('editor').innerHTML" class="mt-5 w-full rounded-xl bg-indigo-600 py-3 font-bold text-white">Lưu mẫu</button></form></dialog>
<script>function formatDoc(c){document.execCommand(c,false,null)}function insertTag(t){document.getElementById('editor').focus();document.execCommand('insertText',false,t)}</script>
@endsection
