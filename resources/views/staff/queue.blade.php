@extends('layouts.app')
@section('title', $title)
@section('content')
<div class="page-head"><div><h1 class="page-title">{{ $title }}</h1><p class="page-subtitle">{{ $subtitle }}</p></div></div>
<div class="metrics"><div class="metric"><small>عدد الطلبات المطابقة</small><strong>{{ $requests->total() }}</strong></div></div>
<section class="system-card stack">
    <form method="GET" class="filter-grid">
        @if(isset($filters['patient_id']))<input type="hidden" name="patient_id" value="{{ $filters['patient_id'] }}">@endif
        <div class="field"><label for="search">بحث</label><input id="search" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="رقم الطلب، الهوية، الاسم" maxlength="100"></div>
        @if(count($statuses)>1)<div class="field"><label for="status">الحالة</label><select id="status" name="status"><option value="">جميع الحالات</option>@foreach($statuses as $status)<option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ \App\Support\UiLabels::status($status) }}</option>@endforeach</select></div>@endif
        <div class="field"><label for="from">من تاريخ إنشاء الطلب</label><x-date-picker id="from" name="from" :value="$filters['from'] ?? ''" :clearable="true" /></div>
        <div class="field"><label for="to">إلى تاريخ إنشاء الطلب</label><x-date-picker id="to" name="to" :value="$filters['to'] ?? ''" :clearable="true" /></div>
        <div class="actions"><button type="submit" class="btn-primary">بحث</button><a href="{{ url()->current() }}" class="btn-secondary">تفريغ</a></div>
    </form>
    <div class="table-wrap"><table><thead><tr><th>رقم الطلب</th><th>المراجع</th><th>رقم الهوية</th><th>التاريخ</th><th>الحالة</th><th>الرسوم</th><th>الإجراء</th></tr></thead><tbody>
    @forelse($requests as $item)
        <tr><td><bdi>{{ $item->request_number }}</bdi></td><td>{{ $item->patient->full_name }}</td><td><bdi class="number">{{ $item->patient->national_id }}</bdi></td><td class="nowrap">{{ $item->created_at->format('Y-m-d') }}</td><td><x-status :value="$item->status" /></td><td class="nowrap">{{ $item->amountDue() }} ₪ @if($item->exemption_percent > 0)<small> (إعفاء {{ $item->exemption_percent }}%)</small>@endif</td><td><a class="btn-primary" href="{{ route('staff.requests.show',$item->id) }}">عرض الطلب</a></td></tr>
    @empty<tr><td colspan="7" class="empty">لا توجد طلبات مطابقة.</td></tr>@endforelse
    </tbody></table></div>
    <x-pager :paginator="$requests" />
</section>
@endsection
