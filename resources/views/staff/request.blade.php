@extends('layouts.app')
@section('title', 'تفاصيل طلب الفحص')
@section('content')
@php
    $status = $screening->status;
    $patient = $screening->patient;
    $exempt = $screening->exemption_percent > 0;
    $backRoute = match($role) {
        'registration'=>'registration.requests',
        'finance'=>$screening->payment ? 'finance.history' : 'finance.pending',
        'laboratory'=>match($status){'approved'=>'laboratory.incoming','lab_accepted'=>'laboratory.work','results_ready'=>'laboratory.ready',default=>'laboratory.completed'},
        default=>'management.requests',
    };
@endphp
<div class="page-head"><div><h1 class="page-title">تفاصيل طلب الفحص <bdi>{{ $screening->request_number }}</bdi></h1><p class="page-subtitle">تاريخ الإنشاء: {{ $screening->created_at->format('Y-m-d H:i') }}</p></div><div class="actions"><x-status :value="$status" /><a class="btn-secondary" href="{{ route($backRoute) }}">العودة إلى القائمة</a></div></div>
<section class="system-card stack">
    <h2>بيانات المراجع</h2>
    <dl class="details-grid"><div><dt>الاسم الرباعي</dt><dd>{{ $patient->full_name }}</dd></div><div><dt>رقم الهوية</dt><dd><bdi class="number">{{ $patient->national_id }}</bdi></dd></div>
        @if(in_array($role,['registration','laboratory'],true))<div><dt>تاريخ الميلاد</dt><dd>{{ $patient->date_of_birth?->format('Y-m-d') }}</dd></div><div><dt>الجنس</dt><dd>{{ $patient->gender === 'male' ? 'ذكر' : 'أنثى' }}</dd></div>@endif
    </dl>
    @if($role==='registration')<div><a href="{{ route('dashboard',['patient'=>$patient->id]) }}" class="btn-secondary">عرض ملف المراجع</a></div>@endif
</section>
<section class="system-card stack">
    <h2>الدفع وحالة الطلب</h2>
    <dl class="details-grid"><div><dt>رسوم الفحص الأصلية</dt><dd>{{ $screening->fee }} شيكل</dd></div><div><dt>نسبة الإعفاء</dt><dd>{{ $screening->exemption_percent }}%</dd></div><div><dt>قيمة الإعفاء</dt><dd>{{ $screening->exemption_amount }} شيكل</dd></div><div><dt>المبلغ المطلوب بعد الإعفاء</dt><dd>{{ $screening->amountDue() }} شيكل</dd></div><div><dt>المبلغ المحصل</dt><dd>{{ $screening->payment ? $screening->payment->amount . ' شيكل' : '—' }}</dd></div><div><dt>حالة الدفع</dt><dd>{{ $screening->payment ? ($screening->exemption_percent === 100 ? 'معفى بالكامل' : 'تم التأكيد') : 'بانتظار الدفع' }}</dd></div><div><dt>وقت التسوية المالية</dt><dd>{{ $screening->payment?->confirmed_at?->format('Y-m-d H:i') ?? '—' }}</dd></div><div><dt>وقت اعتماد الطلب</dt><dd>{{ $screening->approved_at?->format('Y-m-d H:i') ?? '—' }}</dd></div><div><dt>حالة الطلب</dt><dd><x-status :value="$status" /></dd></div></dl>
    @if($exempt && in_array($role,['finance','management'],true))<div class="notice notice-warning">سبب الإعفاء: {{ $screening->exemption_reason }}<br>نفذه: {{ $screening->exemptedBy?->name ?? '—' }} — {{ $screening->exempted_at?->format('Y-m-d H:i') }}</div>@endif
    @if($status === 'on_hold')<div class="notice notice-warning">الطلب معلّق. السبب: {{ $screening->hold_reason ?: 'لم يحدد' }}</div>@endif
</section>
@if($role==='registration')
    <section class="system-card stack"><h2>إجراءات التسجيل</h2>
        @if($status==='payment_confirmed')
        <form method="POST" action="{{ route('staff.request.approve',$screening->id) }}" data-workflow data-confirm="اعتماد الطلب وإرساله إلى المختبر؟" class="actions">@csrf<button type="submit" class="btn-primary">اعتماد الطلب</button><span class="muted">{{ $screening->exemption_percent === 100 ? 'تم إعفاء الطلب بالكامل من المالية.' : 'تم تأكيد الدفع من المالية.' }}</span></form>
        @endif
        @if($screening->approved_at && in_array($status,['approved','lab_accepted','results_ready','completed'],true))<div><a class="btn-primary" href="{{ route('registration.print',$screening->id) }}" target="_blank" rel="noopener">طباعة طلب الفحص</a></div>@endif
        @if(in_array($status,\App\Support\ScreeningStatus::HOLDABLE,true))
        <form method="POST" action="{{ route('staff.request.hold',$screening->id) }}" data-workflow data-confirm="تعليق الطلب؟" class="stack">@csrf<div class="field"><label for="hold-reason">سبب التعليق (اختياري)</label><textarea name="hold_reason" id="hold-reason" maxlength="1000" rows="2">{{ old('hold_reason') }}</textarea></div><div><button type="submit" class="btn-danger">تعليق الطلب</button></div></form>
        @elseif($status==='on_hold')<form method="POST" action="{{ route('staff.request.resume',$screening->id) }}" data-workflow data-confirm="استئناف الطلب؟">@csrf<button type="submit" class="btn-primary">استئناف الطلب</button></form>
        @else <p class="muted">لا توجد إجراءات تسجيل إضافية لهذه الحالة.</p>@endif
    </section>
@elseif($role==='finance')
    <section class="system-card stack"><h2>إجراءات المالية</h2>
        @if($status==='pending_payment')
            <p class="muted">راجع إثبات التحويل البنكي في النظام المالي قبل تأكيد الدفع. لا يتم إصدار إيصال مالي من هذا النظام.</p>
            <form method="POST" action="{{ route('staff.payment.confirm',$screening->id) }}" data-workflow data-confirm="تأكيد استلام رسوم الفحص؟" class="stack">@csrf<input type="hidden" name="expected_amount" value="{{ $screening->amountDue() }}"><label class="check-label"><input type="checkbox" name="proof_checked" value="1" required> تم التحقق من إثبات التحويل البنكي بقيمة {{ $screening->amountDue() }} شيكل.</label><div><button type="submit" class="btn-primary">تأكيد الدفع</button></div></form>
            @if(!$exempt)
            <details class="stack" @if(old('exemption_percent') || $errors->has('exemption_reason') || $errors->has('exemption_percent')) open @endif>
                <summary class="btn-secondary">إعفاء من الرسوم</summary>
                <form method="POST" action="{{ route('staff.payment.exempt',$screening->id) }}" data-workflow data-confirm="تأكيد نسبة الإعفاء المختارة؟ لا يمكن تغييرها بعد الحفظ." class="stack">@csrf
                    <div class="field"><label for="exemption-percent">نسبة الإعفاء</label><select name="exemption_percent" id="exemption-percent" required>
                        <option value="">اختر نسبة الإعفاء</option>
                        @foreach([25,50,75,100] as $percent)
                            @php($remaining = (round((float)$screening->fee*100) - round((float)$screening->fee*100*$percent/100))/100)
                            <option value="{{ $percent }}" @selected((string)old('exemption_percent') === (string)$percent)>{{ $percent }}% — المتبقي {{ number_format($remaining,2,'.','') }} شيكل</option>
                        @endforeach
                    </select></div>
                    <p class="muted">الإعفاء لهذا الطلب فقط. الإعفاء الجزئي يتطلب تأكيد دفع المبلغ المتبقي؛ الإعفاء الكامل يرسل الطلب إلى التسجيل مباشرة.</p>
                    <div class="field"><label for="exemption-reason">سبب الإعفاء (مطلوب)</label><textarea name="exemption_reason" id="exemption-reason" rows="2" maxlength="500" required>{{ old('exemption_reason') }}</textarea></div>
                    <div><button type="submit" class="btn-primary">تأكيد الإعفاء</button></div>
                </form>
            </details>
            @else<p class="muted">تم تسجيل الإعفاء بنسبة {{ $screening->exemption_percent }}%. يرجى تأكيد دفع المبلغ المتبقي.</p>@endif
        @else<p class="muted">لا يمكن تنفيذ دفع أو إعفاء جديد لهذا الطلب في حالته الحالية.</p>@endif
    </section>
@elseif($role==='laboratory')
    <section class="system-card stack"><h2>إجراءات المختبر</h2>
        @if($status==='approved')<p class="muted">الطلب معتمد من التسجيل وجاهز للاستقبال.</p><form method="POST" action="{{ route('staff.lab.accept',$screening->id) }}" data-workflow data-confirm="استقبال طلب الفحص في المختبر؟">@csrf<button type="submit" class="btn-primary">استقبال الطلب</button></form>
        @else
        @if($screening->sample)
            <dl class="details-grid"><div><dt>نوع العينة</dt><dd>دم</dd></div><div><dt>وقت السحب</dt><dd>{{ $screening->sample->collected_at?->format('Y-m-d H:i') }}</dd></div><div><dt>ملاحظات العينة</dt><dd>{{ $screening->sample->notes ?: '—' }}</dd></div></dl>
        @elseif($status==='lab_accepted')
            <form method="POST" action="{{ route('staff.lab.sample',$screening->id) }}" data-workflow data-confirm="تسجيل سحب عينة الدم؟" class="stack">@csrf<div class="field"><label for="sample-notes">ملاحظات سحب العينة (اختياري)</label><textarea id="sample-notes" name="notes" rows="2" maxlength="1000">{{ old('notes') }}</textarea></div><div><button type="submit" class="btn-primary">تسجيل سحب العينة</button></div></form>
        @endif
        @endif
    </section>
    @if($status==='lab_accepted' && $screening->sample)
    <section class="system-card stack">
        <h2>إدخال نتائج الفحص</h2><p class="muted">احفظ النتائج أولاً، ثم اعتمد النسخة المحفوظة بعد مراجعتها. لا يمكن تعديلها بعد الاعتماد.</p>
        <form method="POST" action="{{ route('staff.lab.results',$screening->id) }}" data-workflow class="stack">@csrf
            <div class="table-wrap"><table><thead><tr><th>بند الفحص</th><th>النتيجة</th><th>الوحدة (اختياري)</th></tr></thead><tbody>
            @foreach(config('laboratory.test_items',[]) as $index=>$name)
                @php($saved = $screening->results->firstWhere('test_item',$name))
                <tr><td>{{ $name }}<input type="hidden" name="results[{{ $index }}][test_item]" value="{{ $name }}"></td><td><select aria-label="نتيجة {{ $name }}" name="results[{{ $index }}][result]"><option value="">غير مدخل</option><option value="positive" @selected(old("results.$index.result",$saved?->result)==='positive')>إيجابي</option><option value="negative" @selected(old("results.$index.result",$saved?->result)==='negative')>سلبي</option></select></td><td><input aria-label="وحدة {{ $name }}" name="results[{{ $index }}][unit]" maxlength="50" value="{{ old("results.$index.unit",$saved?->unit) }}"></td></tr>
            @endforeach
            </tbody></table></div><div><button type="submit" class="btn-primary">حفظ النتائج الأولية</button></div>
        </form>
    </section>
    @endif
    @if($screening->results->isNotEmpty())
    <section class="system-card stack"><h2>{{ $status==='lab_accepted' ? 'النتائج المحفوظة حالياً' : 'النتائج المعتمدة' }}</h2>
        <div class="table-wrap"><table><thead><tr><th>البند</th><th>النتيجة</th><th>الوحدة</th></tr></thead><tbody>@foreach($screening->results as $result)<tr><td>{{ $result->test_item }}</td><td>{{ \App\Support\UiLabels::result($result->result) }}</td><td>{{ $result->unit ?: '—' }}</td></tr>@endforeach</tbody></table></div>
        @if($status==='lab_accepted' && $screening->sample && $screening->results->every(fn($result)=>in_array($result->result,['positive','negative'],true)) && collect(config('laboratory.test_items',[]))->diff($screening->results->pluck('test_item'))->isEmpty())
        <form method="POST" action="{{ route('staff.lab.finalize',$screening->id) }}" data-workflow data-confirm="اعتماد النتائج المحفوظة نهائياً؟ لن يمكن تعديلها بعد ذلك.">@csrf<button type="submit" class="btn-primary">اعتماد النتائج المحفوظة</button></form>
        @endif
        @if($status==='results_ready')<form method="POST" action="{{ route('staff.lab.issue',$screening->id) }}" data-workflow data-confirm="إصدار التقرير النهائي لهذا المراجع؟">@csrf<button type="submit" class="btn-primary">إصدار التقرير النهائي</button></form>@endif
        @if($status==='completed')<div class="actions"><a class="btn-primary" href="{{ route('laboratory.print',$screening->id) }}" target="_blank" rel="noopener">طباعة التقرير النهائي</a><span class="muted">وقت الإصدار: {{ $screening->report_issued_at?->format('Y-m-d H:i') }}</span></div>@endif
    </section>
    @endif
@else
    <section class="system-card stack"><h2>متابعة إدارية</h2><p class="muted">عرض للمتابعة فقط، دون تعديل أو اعتماد.</p><div><a class="btn-secondary" href="{{ route('management.audit',['request_id'=>$screening->id]) }}">سجل تدقيق الطلب</a></div></section>
@endif
@endsection
