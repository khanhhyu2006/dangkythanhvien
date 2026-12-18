@extends('layouts.admin')
@section('title','Danh sách đăng ký')
@section('content')
<div class="mb-6"><a href="{{ route('admin.campaigns.index') }}" class="text-sm text-indigo-600">← Chiến dịch</a><h1 class="mt-2 text-3xl font-bold">{{ $campaign->title }}</h1></div>
<div class="mb-5 flex flex-wrap gap-3">
    <form class="flex gap-2" method="GET"><input name="q" value="{{ $search }}" placeholder="Tìm tên, SĐT, mã" class="rounded-lg border px-4 py-2"><select name="status" class="rounded-lg border px-3"><option value="">Tất cả trạng thái</option>@foreach(['pending'=>'Chờ duyệt','approved'=>'Đã duyệt','rejected'=>'Từ chối'] as $key=>$label)<option value="{{ $key }}" @selected($status==$key)>{{ $label }}</option>@endforeach</select><button class="rounded-lg bg-slate-900 px-4 text-white">Lọc</button></form>
    @if($templates->isNotEmpty())
    <div class="ml-auto flex gap-2"><a href="{{ route('admin.campaigns.preview',[$campaign,$templates->first()]) }}" target="_blank" class="rounded-lg border bg-white px-4 py-2">Xem trước & In</a><a href="{{ route('admin.campaigns.export.pdf',[$campaign,'template_id'=>$templates->first()->id]) }}" class="rounded-lg bg-red-600 px-4 py-2 text-white">PDF</a><a href="{{ route('admin.campaigns.export.docx',[$campaign,'template_id'=>$templates->first()->id]) }}" class="rounded-lg bg-blue-600 px-4 py-2 text-white">Word</a><a href="{{ route('admin.campaigns.export.xlsx',$campaign) }}" class="rounded-lg bg-emerald-600 px-4 py-2 text-white">Excel</a></div>
    @endif
    <a href="{{ route('admin.campaigns.registrations',[$campaign,'trash'=>request()->boolean('trash') ? 0 : 1]) }}" class="rounded-lg border bg-white px-4 py-2 text-sm {{ request()->boolean('trash')?'border-red-300 text-red-700':'text-slate-600' }}">
        {{ request()->boolean('trash') ? 'Quay lại danh sách' : 'Thùng rác' }}
    </a>
</div>
<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
<div class="overflow-x-auto"><table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-4">Mã / Người đăng ký</th><th class="p-4">Liên hệ</th><th class="p-4">Trạng thái</th><th class="p-4">Thời gian</th><th class="p-4">Thao tác</th></tr></thead><tbody>
@forelse($registrations as $registration)
<tr class="border-t"><td class="p-4"><b>{{ $registration->full_name }}</b><div class="text-xs text-slate-500">{{ $registration->reg_code }}</div></td><td class="p-4">{{ $registration->phone }}<div class="text-xs text-slate-500">{{ $registration->email }}</div></td><td class="p-4"><span class="rounded-full px-3 py-1 text-xs {{ $registration->status==='approved'?'bg-emerald-50 text-emerald-700':($registration->status==='rejected'?'bg-red-50 text-red-700':'bg-amber-50 text-amber-700') }}">{{ $registration->status }}</span></td><td class="p-4">{{ $registration->created_at->format('d/m/Y H:i') }}</td><td class="p-4"><div class="flex gap-2">@if(request()->boolean('trash'))<form method="POST" action="{{ route('admin.registrations.restore',$registration->id) }}">@csrf<button class="rounded border px-2 py-1 text-emerald-700">Khôi phục</button></form>@else<form method="POST" action="{{ route('admin.registrations.status',$registration) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="approved"><button class="rounded border px-2 py-1">Duyệt</button></form><form method="POST" action="{{ route('admin.registrations.status',$registration) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="rejected"><button class="rounded border px-2 py-1">Từ chối</button></form><form method="POST" action="{{ route('admin.registrations.destroy',$registration) }}" onsubmit="return confirm('Chuyển vào thùng rác?')">@csrf @method('DELETE')<button class="rounded border px-2 py-1 text-red-600">Xóa</button></form>@endif</div></td></tr>
@empty
<tr><td colspan="5" class="p-10 text-center text-slate-500">Không có dữ liệu phù hợp.</td></tr>
@endforelse
</tbody></table></div></div>
<div class="mt-5">{{ $registrations->links() }}</div>
@endsection
