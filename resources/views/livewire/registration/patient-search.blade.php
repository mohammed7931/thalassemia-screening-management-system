<div class="stack">
    <section class="system-card stack">
        <div class="section-head"><h2>البحث عن مراجع</h2><button type="button" class="btn-primary" wire:click="openNewPatient">+ مراجع جديد</button></div>
        <form wire:submit="search" class="stack">
            <div class="field"><label for="nationalId">رقم الهوية الوطنية</label><div class="toolbar"><input id="nationalId" type="text" dir="ltr" inputmode="numeric" maxlength="9" wire:model="nationalId" placeholder="أدخل رقم الهوية المكون من 9 أرقام"><button type="submit" class="btn-primary">بحث</button><button type="button" wire:click="clearSearch" class="btn-secondary">تفريغ</button></div>@error('nationalId')<p class="field-error">{{ $message }}</p>@enderror</div>
        </form>
        <p wire:loading wire:target="search" class="muted">جارٍ البحث...</p>
        @if($patientCreated)<div class="notice notice-success" role="status">تم تسجيل المراجع بنجاح.</div>@endif
        @if($searched && !$patient && !$showNewPatient)<div class="notice notice-warning">لا يوجد مراجع بهذا الرقم. يمكنك تسجيل مراجع جديد.</div>@endif
        @if(!$searched && !$showNewPatient)<div class="empty">أدخل رقم الهوية لاسترجاع بيانات المراجع وطلباته.</div>@endif
    </section>
    @if($showNewPatient)
    <section class="system-card stack">
        <div class="section-head"><h2>تسجيل مراجع جديد</h2><button type="button" wire:click="closeNewPatient" class="btn-secondary btn-sm">إغلاق</button></div>
        <form wire:submit="savePatient" class="stack">
            <div class="form-grid">
                <div class="field"><label for="new-id">رقم الهوية *</label><input id="new-id" type="text" wire:model.live.debounce.500ms="newPatient.national_id" maxlength="9" dir="ltr" inputmode="numeric">@error('newPatient.national_id')<p class="field-error">{{ $message }}</p><button type="button" class="btn-secondary btn-sm" wire:click="useExistingPatient">البحث عن هذا المراجع</button>@enderror</div>
                <div class="field"><label for="new-name">الاسم الرباعي *</label><input id="new-name" type="text" wire:model="newPatient.full_name" maxlength="255" placeholder="الاسم الرباعي بالعربية">@error('newPatient.full_name')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="new-dob">تاريخ الميلاد *</label><div class="dob-picker" data-dob-picker data-dob-max="{{ now()->toDateString() }}">
    <div class="dob-control">
        <input id="new-dob" type="text" dir="ltr" readonly autocomplete="off" placeholder="YYYY-MM-DD" wire:model="newPatient.date_of_birth" data-dob-value>
        <button type="button" class="btn-secondary" data-dob-open aria-controls="new-dob-panel" aria-expanded="false">اختيار التاريخ</button>
    </div>
    <div id="new-dob-panel" class="dob-panel" data-dob-panel wire:ignore hidden role="group" aria-label="اختيار تاريخ الميلاد">
        <div class="dob-head">
            <button type="button" class="dob-small" data-dob-back hidden>رجوع</button>
            <strong data-dob-title aria-live="polite">اختر السنة</strong>
            <button type="button" class="dob-small" data-dob-close>إغلاق</button>
        </div>
        <div class="dob-decade" data-dob-decade-row>
            <label for="new-dob-decade">الفترة الزمنية</label>
            <select id="new-dob-decade" data-dob-decade dir="ltr"></select>
        </div>
        <div class="dob-grid" data-dob-grid></div>
    </div>
</div>@error('newPatient.date_of_birth')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="new-gender">الجنس *</label><select id="new-gender" wire:model="newPatient.gender"><option value="">اختر الجنس</option><option value="male">ذكر</option><option value="female">أنثى</option></select>@error('newPatient.gender')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="new-phone">رقم الهاتف *</label><input id="new-phone" type="text" wire:model="newPatient.phone" dir="ltr" maxlength="10" inputmode="numeric">@error('newPatient.phone')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="field"><label for="new-gov">المحافظة *</label><input id="new-gov" type="text" wire:model="newPatient.governorate" maxlength="255">@error('newPatient.governorate')<p class="field-error">{{ $message }}</p>@enderror</div>
                <div class="field wide"><label for="new-address">العنوان *</label><textarea id="new-address" wire:model="newPatient.address" maxlength="255" rows="3"></textarea>@error('newPatient.address')<p class="field-error">{{ $message }}</p>@enderror</div>
            </div>
            <div class="actions"><button type="submit" class="btn-primary" wire:loading.attr="disabled" wire:target="savePatient,newPatient.national_id" @disabled($errors->has('newPatient.national_id'))><span wire:loading.remove wire:target="savePatient">حفظ بيانات المراجع</span><span wire:loading wire:target="savePatient">جارٍ الحفظ...</span></button><button type="button" wire:click="closeNewPatient" class="btn-secondary">إلغاء</button></div>
        </form>
    </section>
    @endif
    @if($patient && !$showNewPatient)
    <section class="system-card stack">
        <div class="section-head"><h2>بيانات المراجع</h2><span class="status status-completed">مسجل</span></div>
        <dl class="details-grid"><div><dt>الاسم الرباعي</dt><dd>{{ $patient->full_name }}</dd></div><div><dt>رقم الهوية</dt><dd><bdi class="number">{{ $patient->national_id }}</bdi></dd></div><div><dt>تاريخ الميلاد</dt><dd>{{ $patient->date_of_birth?->format('Y-m-d') }}</dd></div><div><dt>الجنس</dt><dd>{{ $patient->gender === 'male' ? 'ذكر' : 'أنثى' }}</dd></div><div><dt>رقم الهاتف</dt><dd><bdi class="number">{{ $patient->phone }}</bdi></dd></div><div><dt>المحافظة</dt><dd>{{ $patient->governorate }}</dd></div><div><dt>العنوان</dt><dd>{{ $patient->address }}</dd></div></dl>
        <hr class="divider">
        <form method="POST" action="{{ route('staff.request.create') }}" data-workflow data-confirm="هل تريد إنشاء طلب فحص جديد لهذا المراجع بقيمة 20 شيكل؟" class="actions">@csrf<input type="hidden" name="patient_id" value="{{ $patient->id }}"><button type="submit" class="btn-primary">+ إنشاء طلب فحص</button><span class="muted">الرسوم: 20 شيكل · تحويل بنكي</span></form>
    </section>
    <section class="system-card stack"><div class="section-head"><h2>آخر طلبات الفحص (حتى 10)</h2><a class="btn-secondary btn-sm" href="{{ route('registration.requests',['patient_id'=>$patient->id]) }}">جميع الطلبات</a></div>
        <div class="table-wrap"><table><thead><tr><th>رقم الطلب</th><th>التاريخ</th><th>الحالة</th><th>الإجراء</th></tr></thead><tbody>@forelse($requests as $item)<tr wire:key="history-{{ $item->id }}"><td><bdi>{{ $item->request_number }}</bdi></td><td>{{ $item->created_at->format('Y-m-d') }}</td><td><x-status :value="$item->status" /></td><td><a class="btn-secondary" href="{{ route('staff.requests.show',$item->id) }}">عرض الطلب</a></td></tr>@empty<tr><td colspan="4" class="empty">لا توجد طلبات فحص سابقة.</td></tr>@endforelse</tbody></table></div>
    </section>
    @endif
</div>
