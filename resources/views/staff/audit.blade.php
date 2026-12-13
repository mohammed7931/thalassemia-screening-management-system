@extends('layouts.app')
@section('title','سجل التدقيق')
@section('content')
<div><h1 class="page-title">سجل التدقيق</h1><p class="page-subtitle">تتبع العمليات المسجلة والموظفين وتغيرات حالة الطلب</p></div>
<section class="system-card stack"><form method="GET" class="filter-grid">
    @foreach(['request_id'=>'المعرف الداخلي للطلب','patient_id'=>'المعرف الداخلي للمراجع','user_id'=>'معرف الموظف'] as $key=>$label)<div class="field"><label for="{{ $key }}">{{ $label }}</label><input type="number" min="1" name="{{ $key }}" id="{{ $key }}" value="{{ request($key) }}"></div>@endforeach
    <div class="field"><label for="action">نوع العملية</label><select name="action" id="action"><option value="">جميع العمليات</option>@foreach(\App\Support\UiLabels::ACTIONS as $key=>$label)<option value="{{ $key }}" @selected(request('action')===$key)>{{ $label }}</option>@endforeach</select></div>
    <div class="field"><label for="from">من تاريخ العملية</label><x-date-picker id="from" name="from" :value="request('from')" :clearable="true" /></div><div class="field"><label for="to">إلى تاريخ العملية</label><x-date-picker id="to" name="to" :value="request('to')" :clearable="true" /></div>
    <div class="actions"><button type="submit" class="btn-primary">بحث</button><a href="{{ route('management.audit') }}" class="btn-secondary">تفريغ</a></div>
</form><p class="muted">عدد السجلات المطابقة: {{ $logs->total() }}</p>
<div class="table-wrap"><table><thead><tr><th>التاريخ والوقت</th><th>الموظف</th><th>العملية</th><th>الطلب</th><th>المراجع</th><th>الحالة السابقة</th><th>الحالة الجديدة</th></tr></thead><tbody>
@forelse($logs as $log)<tr><td class="nowrap">{{ $log->created_at->format('Y-m-d H:i') }}</td><td>{{ $log->user?->name ?? '—' }}<div class="muted">{{ \App\Support\UiLabels::ROLES[$log->user?->role] ?? '—' }}</div></td><td>{{ \App\Support\UiLabels::ACTIONS[$log->action] ?? $log->action }}</td><td>@if($log->screeningRequest)<a class="btn-secondary btn-sm" href="{{ route('staff.requests.show',$log->screening_request_id) }}">{{ $log->screeningRequest->request_number }}</a>@else — @endif</td><td>{{ $log->patient?->full_name ?? '—' }}</td><td>{{ \App\Support\UiLabels::status($log->old_status) }}</td><td>{{ \App\Support\UiLabels::status($log->new_status) }}</td></tr>@empty<tr><td colspan="7" class="empty">لا توجد سجلات مطابقة.</td></tr>@endforelse
</tbody></table></div><x-pager :paginator="$logs" /></section>
@endsection
