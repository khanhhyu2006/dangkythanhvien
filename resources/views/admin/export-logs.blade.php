@extends('layouts.admin')
@section('title','Lịch sử xuất file')
@section('content')
<div class="mb-6"><h1 class="text-3xl font-bold">Lịch sử xuất file & in ấn</h1></div>
<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
<table class="w-full text-sm"><thead class="bg-slate-50 text-left text-slate-500"><tr><th class="p-4">Thời gian</th><th class="p-4">Chiến dịch</th><th class="p-4">Mẫu</th><th class="p-4">Định dạng</th><th class="p-4">Số bản ghi</th><th class="p-4">Người thực hiện</th></tr></thead><tbody>
@forelse($logs as $log)
<tr class="border-t"><td class="p-4">{{ $log->exported_at?->format('d/m/Y H:i') }}</td><td class="p-4">{{ $log->campaign?->title }}</td><td class="p-4">{{ $log->template?->name ?? '—' }}</td><td class="p-4 uppercase"><b>{{ $log->format }}</b></td><td class="p-4">{{ $log->total_records }}</td><td class="p-4">{{ $log->user?->name }}</td></tr>
@empty
<tr><td colspan="6" class="p-10 text-center text-slate-500">Chưa có lịch sử xuất file.</td></tr>
@endforelse
</tbody></table></div>
<div class="mt-5">{{ $logs->links() }}</div>
@endsection
