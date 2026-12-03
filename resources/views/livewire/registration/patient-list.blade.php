<div class="stack">
    <div class="metrics"><div class="metric"><small>إجمالي المراجعين المسجلين</small><strong>{{ $totalPatients }}</strong></div></div>
    <section class="system-card stack">
        <h2>قائمة المراجعين</h2>
        <div class="toolbar"><input type="search" aria-label="البحث عن مراجع" wire:model.live.debounce.350ms="search" maxlength="100" placeholder="البحث بالاسم أو رقم الهوية أو الهاتف"><button type="button" wire:click="clearSearch" class="btn-secondary">تفريغ</button></div>
        <p class="muted">عدد نتائج البحث: {{ $patients->total() }}</p>
        <div class="table-wrap"><table><thead><tr><th>#</th><th>رقم الهوية</th><th>الاسم الرباعي</th><th>الجنس</th><th>رقم الهاتف</th><th>المحافظة</th><th>الإجراء</th></tr></thead><tbody>
            @forelse($patients as $patient)
            <tr wire:key="patient-{{ $patient->id }}"><td>{{ $patients->firstItem() + $loop->index }}</td><td><bdi class="number">{{ $patient->national_id }}</bdi></td><td>{{ $patient->full_name }}</td><td>{{ $patient->gender === 'male' ? 'ذكر' : 'أنثى' }}</td><td><bdi class="number">{{ $patient->phone }}</bdi></td><td>{{ $patient->governorate }}</td><td><a class="btn-primary" href="{{ route('dashboard',['patient'=>$patient->id]) }}">اختيار</a></td></tr>
            @empty<tr><td colspan="7" class="empty">لا توجد سجلات مطابقة.</td></tr>@endforelse
        </tbody></table></div>
        @if($patients->hasPages())<nav class="pagination" aria-label="تصفح الصفحات"><button type="button" wire:click="previousPage" @disabled($patients->onFirstPage())>السابق</button><span class="current">{{ $patients->currentPage() }} / {{ $patients->lastPage() }}</span><button type="button" wire:click="nextPage" @disabled(!$patients->hasMorePages())>التالي</button></nav>@endif
    </section>
</div>
