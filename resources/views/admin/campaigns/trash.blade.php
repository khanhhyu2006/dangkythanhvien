@extends('layouts.admin')
@section('title','Thùng rác chiến dịch')
@section('content')
<div class="mb-6"><h1 class="text-3xl font-bold">Thùng rác chiến dịch</h1></div>
<div class="overflow-hidden rounded-2xl bg-white">
@forelse($campaigns as $campaign)
<div class="flex flex-wrap items-center justify-between gap-3 border-b p-5">
    <div>
        <b>{{ $campaign->title }}</b>
        <div class="text-sm text-slate-500">{{ $campaign->slug }} · {{ $campaign->registrations_count }} đăng ký</div>
    </div>
    <div class="flex gap-2">
        <form method="POST" action="{{ route('admin.campaigns.restore',$campaign->id) }}">
            @csrf
            <button class="rounded-lg border px-4 py-2 text-sm text-emerald-700">Khôi phục</button>
        </form>
        @if(auth()->user()?->isSuperAdmin())
            <form method="POST" action="{{ route('admin.campaigns.force-destroy', $campaign->id) }}" onsubmit="return confirm('Xóa vĩnh viễn chiến dịch và toàn bộ dữ liệu liên quan? Không thể hoàn tác!')">
                @csrf @method('DELETE')
                <button class="rounded-lg border border-red-200 bg-red-50 px-4 py-2 text-sm font-semibold text-red-700">Xóa vĩnh viễn</button>
            </form>
        @endif
    </div>
</div>
@empty
<div class="p-10 text-center text-slate-500">Thùng rác trống.</div>
@endforelse
</div>
<div class="mt-5">{{ $campaigns->links() }}</div>
@endsection
