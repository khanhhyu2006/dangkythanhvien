@extends('layouts.app')
@section('title', 'Xác nhận đăng ký')
@section('content')
<section class="mx-auto max-w-xl px-4 py-7 sm:px-5 sm:py-12">
    <div class="glass overflow-hidden rounded-2xl text-center sm:rounded-3xl">
        <div class="h-1.5 w-full bg-gradient-to-r from-emerald-500 via-teal-500 to-indigo-500"></div>
        <div class="p-5 sm:p-8">
            <div class="mx-auto grid h-16 w-16 place-items-center rounded-2xl bg-emerald-100 text-emerald-600 shadow-xs ring-4 ring-emerald-50">
                <svg class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h1 class="mt-5 text-2xl font-extrabold tracking-tight text-slate-900">Đăng ký thành công!</h1>
            <p class="mt-1.5 text-sm font-medium text-indigo-600">{{ $campaign->title }}</p>
            <div class="my-6 rounded-2xl border border-slate-200/80 bg-slate-50/90 p-4">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-slate-500">Mã tra cứu của bạn</div>
                <div class="mt-2 flex flex-wrap items-center justify-center gap-2.5">
                    <div id="regCodeText" class="whitespace-nowrap font-mono text-xl font-extrabold tracking-wide text-indigo-700 sm:text-2xl">{{ $registration->reg_code }}</div>
                    <button type="button" id="copyRegCodeBtn" class="rounded-lg border border-indigo-200 bg-white px-3 py-1.5 text-xs font-semibold text-indigo-700 shadow-xs transition-colors hover:bg-indigo-50">Chép mã</button>
                </div>
            </div>
            <div class="mx-auto w-fit rounded-2xl border border-slate-200 bg-white p-3.5 shadow-xs">{!! $qr !!}</div>
            <div class="mt-6 space-y-1.5 rounded-2xl border border-slate-200 bg-slate-50/80 p-4 text-left text-xs text-slate-600">
                <div class="font-bold text-slate-800">Bạn nên làm tiếp theo:</div>
                <div>1. Lưu lại <b>mã đăng ký</b> hoặc chụp màn hình mã QR này.</div>
                <div>2. Tải <b>phiếu xác nhận PDF</b> để đối chiếu khi cần.</div>
                <div>3. Xuất trình mã QR khi đến tham gia để được check-in nhanh.</div>
            </div>
            <div class="mt-6 flex flex-col gap-3 sm:flex-row">
                <a href="{{ route('public.lookup', ['ma'=>$registration->reg_code]) }}" class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 font-semibold text-slate-700 transition-colors hover:bg-slate-50">Tra cứu</a>
                <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="flex-1 rounded-xl bg-gradient-to-r from-indigo-600 to-violet-600 px-4 py-3 font-semibold text-white shadow-md shadow-indigo-500/20 transition-all duration-200 hover:from-indigo-700 hover:to-violet-700">Tải phiếu PDF</a>
            </div>
            <a href="{{ route('public.home') }}" class="mt-5 inline-block text-sm font-medium text-slate-500 transition-colors hover:text-indigo-600">← Về trang chủ</a>
        </div>
    </div>
</section>
@pushOnce('scripts')
<script>
document.getElementById('copyRegCodeBtn')?.addEventListener('click', async function () {
    const code = document.getElementById('regCodeText')?.textContent?.trim() || '';
    try {
        await navigator.clipboard.writeText(code);
    } catch {
        const temp = document.createElement('input');
        temp.value = code;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        temp.remove();
    }
    this.textContent = 'Đã chép!';
    setTimeout(() => { this.textContent = 'Chép mã'; }, 1500);
});
</script>
@endPushOnce
@endsection
