@props(['id', 'value' => '', 'max' => null, 'defaultYear' => null, 'clearable' => false])
@php($label = $clearable ? ($id === 'from' ? 'تاريخ البداية' : 'تاريخ النهاية') : 'تاريخ الميلاد')
<div class="staff-date" wire:key="{{ $id }}"
     x-data="staffDatePicker(@js(now()->toDateString()), @js($max), @js($defaultYear))">
    <div class="staff-date-control">
        <button type="button" @click="open()" aria-haspopup="dialog" aria-label="اختيار {{ $label }}">
            <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true">
                <rect x="3" y="5" width="18" height="16" rx="2"/>
                <path d="M16 3v4M8 3v4M3 10h18"/>
            </svg>
        </button>
        <input id="{{ $id }}" x-ref="field" value="{{ $value }}" autocomplete="off" {{ $attributes }} type="text" readonly dir="ltr"
               aria-required="{{ !$clearable ? 'true' : 'false' }}" placeholder="YYYY-MM-DD"
               aria-haspopup="dialog" @click="open()" @keydown.enter.prevent="open()" @keydown.space.prevent="open()">
        @if($clearable)
            <button type="button" class="staff-date-clear" @click="commit('')" aria-label="مسح {{ $label }}" title="مسح التاريخ">×</button>
        @endif
    </div>
    <dialog wire:ignore x-ref="panel" class="staff-date-panel" aria-label="{{ $label }}"
            @click.self="$refs.panel.close()">
        <div class="staff-date-body">
            <header>
                <strong aria-live="polite" x-text="heading"></strong>
                <button type="button" @click="$refs.panel.close()">إغلاق</button>
            </header>
            <div class="staff-decades" x-show="step === 'year'">
                <button type="button" @click="decade -= 10" :disabled="decade === 1900" aria-label="العقد السابق">→</button>
                @if($clearable)
                <span dir="ltr" x-text="decade + ' – ' + Math.min(decade + 9, maxYear)"></span>
                @else
                <select dir="ltr" x-model.number="decade" aria-label="الفترة الزمنية">
                    <template x-for="start in decades" :key="start">
                        <option :value="start" :selected="start === decade" x-text="start + ' – ' + Math.min(start + 9, maxYear)"></option>
                    </template>
                </select>
                @endif
                <button type="button" @click="decade += 10" :disabled="decade + 10 > maxYear" aria-label="العقد التالي">←</button>
            </div>
            <div class="staff-date-grid" :data-step="step" x-ref="choices">
                <template x-for="item in options" :key="step + item.value">
                    <button type="button" :disabled="item.disabled" :aria-pressed="item.selected"
                            @click="choose(item.value)" x-text="item.label"></button>
                </template>
            </div>
            <footer>
                <button type="button" @click="commit(today)">اليوم</button>
                <button type="button" x-show="step !== 'year'" @click="back()">رجوع</button>
            </footer>
        </div>
    </dialog>
</div>
