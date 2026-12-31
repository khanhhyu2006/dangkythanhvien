@extends('layouts.app')
@section('title', 'Xác nhận đăng ký')
@section('content')
<section class="mx-auto max-w-xl px-4 py-7 sm:px-5 sm:py-12">
    <div class="glass rounded-2xl p-5 text-center sm:rounded-3xl sm:p-8">
        <div class="mx-auto grid h-16 w-16 place-items-center rounded-full bg-emerald-100 text-3xl text-emerald-600">✓</div>
        <h1 class="mt-5 text-2xl font-bold">Đăng ký thành công!</h1>
        <p class="mt-2 text-slate-600">{{ $campaign->title }}</p>
        <div class="my-6 rounded-xl bg-slate-50 p-4">
            <div class="text-xs uppercase text-slate-500">Mã tra cứu của bạn</div>
            <div class="mt-2 flex items-center justify-center gap-3">
                <div id="regCodeText" class="text-2xl font-bold text-indigo-700">{{ $registration->reg_code }}</div>
                <button type="button" id="copyRegCodeBtn" class="rounded-lg border border-indigo-200 bg-white px-3 py-1 text-xs font-semibold text-indigo-700 hover:bg-indigo-50">Chép mã</button>
            </div>
        </div>
        <div class="mx-auto w-fit rounded-xl border bg-white p-3">{!! $qr !!}</div>
        <div class="mt-6 rounded-xl border border-slate-200 bg-slate-50 p-4 text-left text-xs text-slate-600 space-y-1.5">
            <div class="font-bold text-slate-800">Bạn nên làm tiếp theo:</div>
            <div>1. Lưu lại <b>mã đăng ký</b> hoặc chụp màn hình mã QR này.</div>
            <div>2. Tải <b>phiếu xác nhận PDF</b> để đối chiếu khi cần.</div>
            <div>3. Xuất trình mã QR khi đến tham gia để được check-in nhanh.</div>
        </div>
        <div class="mt-6 flex flex-col gap-3 sm:flex-row">
            <a href="{{ route('public.lookup', ['ma'=>$registration->reg_code]) }}" class="flex-1 rounded-xl border border-slate-300 bg-white px-4 py-3 font-semibold text-slate-700 hover:bg-slate-50">Tra cứu</a>
            <a href="{{ route('public.individual.pdf', $registration->reg_code) }}" class="flex-1 rounded-xl bg-indigo-600 px-4 py-3 font-semibold text-white hover:bg-indigo-700">Tải phiếu PDF</a>
        </div>
        <a href="{{ route('public.home') }}" class="mt-5 inline-block text-sm font-medium text-slate-500 hover:text-indigo-600">← Về trang chủ</a>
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
