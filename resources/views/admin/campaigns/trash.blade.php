@extends('layouts.admin')
@section('title','Thùng rác chiến dịch')
@section('content')
<div class="mb-6"><h1 class="text-3xl font-bold">Thùng rác chiến dịch</h1></div>
<div class="overflow-hidden rounded-2xl bg-white">
@forelse($campaigns as $campaign)
<div class="flex items-center justify-between border-b p-5">
    <div><b>{{ $campaign->title }}</b><div class="text-sm text-slate-500">{{ $campaign->slug }}</div></div>
    <form method="POST" action="{{ route('admin.campaigns.restore',$campaign->id) }}">@csrf<button class="rounded-lg border px-4 py-2 text-sm text-emerald-700">Khôi phục</button></form>
</div>
@empty
<div class="p-10 text-center text-slate-500">Thùng rác trống.</div>
@endforelse
</div>
<div class="mt-5">{{ $campaigns->links() }}</div>
@endsection
