@php
    $rawDate = is_string($value ?? null) ? $value : null;
    $displayDate = \App\Support\VietnameseDate::toDisplay($rawDate);
    $isoDate = \App\Support\VietnameseDate::toStorage($rawDate) ?? '';
@endphp
<div class="vn-date-wrap relative flex items-center">
    <input
        type="text"
        name="{{ $name }}"
        value="{{ $displayDate }}"
        inputmode="numeric"
        maxlength="10"
        placeholder="dd/mm/yyyy"
        @if(!empty($required)) required @endif
        class="vn-date-input {{ $inputClass ?? 'w-full rounded-xl border border-slate-300 px-4 py-3 outline-none focus:border-indigo-500' }} pr-10"
    >
    <button
        type="button"
        class="vn-date-trigger absolute right-2 rounded p-1 text-slate-500 hover:bg-slate-100 hover:text-indigo-600"
        title="Chọn từ lịch"
        aria-label="Chọn ngày từ lịch"
    >📅</button>
    <input
        type="date"
        value="{{ $isoDate }}"
        tabindex="-1"
        aria-hidden="true"
        class="vn-date-picker pointer-events-none absolute right-2 h-0 w-0 opacity-0"
    >
</div>
