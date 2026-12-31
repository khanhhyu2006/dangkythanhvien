@extends('layouts.admin')
@section('title','Lịch sử xuất file')
@section('content')
<div class="mb-6 flex flex-wrap items-center justify-between gap-3">
    <h1 class="text-3xl font-bold">Lịch sử xuất file &amp; in ấn</h1>
</div>

<form method="GET" action="{{ route('admin.export-logs') }}" class="mb-5 flex flex-wrap items-center gap-2">
    <select name="campaign_id" class="rounded-xl border bg-white px-3 py-2.5 text-sm">
        <option value="">Tất cả chiến dịch</option>
        @foreach($campaigns as $campaignOption)
            <option value="{{ $campaignOption->id }}" @selected($campaignId === $campaignOption->id)>{{ $campaignOption->title }}</option>
        @endforeach
    </select>
    <select name="format" class="rounded-xl border bg-white px-3 py-2.5 text-sm">
        <option value="">Tất cả định dạng</option>
        @foreach(['pdf' => 'PDF', 'docx' => 'Word (.docx)', 'xlsx' => 'Excel (.xlsx)', 'print' => 'Xem trước / In'] as $key => $label)
            <option value="{{ $key }}" @selected($format === $key)>{{ $label }}</option>
        @endforeach
    </select>
    <button class="rounded-xl bg-slate-900 px-4 py-2.5 text-sm font-semibold text-white">Lọc</button>
    @if($campaignId || $format !== '')
        <a href="{{ route('admin.export-logs') }}" class="rounded-xl border bg-white px-4 py-2.5 text-sm text-slate-600 hover:bg-slate-50">Xóa lọc</a>
    @endif
</form>

<div class="overflow-hidden rounded-2xl bg-white shadow-sm">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-slate-50 text-left text-slate-500">
                <tr>
                    <th class="p-4">Thời gian</th>
                    <th class="p-4">Chiến dịch</th>
                    <th class="p-4">Mẫu</th>
                    <th class="p-4">Định dạng</th>
                    <th class="p-4">Số bản ghi</th>
                    <th class="p-4">Người thực hiện</th>
                </tr>
            </thead>
            <tbody>
                @forelse($logs as $log)
                    <tr class="border-t">
                        <td class="p-4 whitespace-nowrap">{{ $log->exported_at?->format('d/m/Y H:i') }}</td>
                        <td class="p-4">{{ $log->campaign?->title }}</td>
                        <td class="p-4">{{ $log->template?->name ?? '—' }}</td>
                        <td class="p-4 uppercase"><b>{{ $log->format }}</b></td>
                        <td class="p-4">{{ $log->total_records }}</td>
                        <td class="p-4">{{ $log->user?->name }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="p-10 text-center text-slate-500">Chưa có lịch sử xuất file phù hợp.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
<div class="mt-5">{{ $logs->links() }}</div>
@endsection
