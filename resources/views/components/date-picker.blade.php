@props([
    'id',
    'value' => '',
    'max' => null,
    'defaultYear' => null,
    'clearable' => false,
])
<div class="dob-picker" data-dob-picker data-dob-max="{{ $max ?? '9999-12-31' }}" data-dob-default-year="{{ $defaultYear ?? now()->year }}">
    <div class="dob-control">
    <button type="button"
        class="dob-icon"
        data-dob-open
        aria-label="اختيار التاريخ"
        title="اختيار التاريخ"
        aria-controls="{{ $id }}-panel"
        aria-expanded="false">
        <svg width="19" height="19" viewBox="0 0 24 24"
            fill="none" stroke="currentColor"
            stroke-width="1.7" stroke-linecap="round"
            stroke-linejoin="round" aria-hidden="true">
            <rect x="3" y="5" width="18" height="16" rx="2"/>
            <path d="M16 3v4M8 3v4M3 10h18"/>
        </svg>
    </button>

    <input id="{{ $id }}" type="text"
        dir="ltr" readonly autocomplete="off"
        placeholder="YYYY-MM-DD"
        value="{{ $value ?? '' }}"
        {{ $attributes }} data-dob-value>

    @if($clearable)
        <button type="button"
            class="dob-icon dob-clear"
            data-dob-clear
            aria-label="مسح التاريخ"
            title="مسح التاريخ">
            <svg width="16" height="16" viewBox="0 0 24 24"
                fill="none" stroke="currentColor"
                stroke-width="2" stroke-linecap="round"
                aria-hidden="true">
                <path d="m6 6 12 12M18 6 6 18"/>
            </svg>
        </button>
    @endif
</div>
    <div id="{{ $id }}-panel" class="dob-panel" data-dob-panel wire:ignore hidden role="group" aria-label="اختيار التاريخ">
        <div class="dob-head">
            <button type="button" class="dob-small" data-dob-back hidden>رجوع</button>
            <strong data-dob-title aria-live="polite">اختر السنة</strong>
            <button type="button" class="dob-small" data-dob-close>إغلاق</button>
        </div>
        <div class="dob-decade" data-dob-decade-row>
            <label for="{{ $id }}-decade">الفترة الزمنية</label>
            <select id="{{ $id }}-decade" data-dob-decade dir="ltr"></select>
        </div>
        <div class="dob-grid" data-dob-grid></div>
    </div>
</div>