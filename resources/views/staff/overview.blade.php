@extends('layouts.app')
@section('title','لوحة الإحصائيات')
@section('content')
<div class="page-head"><div><h1 class="page-title">لوحة الإحصائيات</h1><p class="page-subtitle">متابعة مؤشرات النظام وأداء مسار الفحص</p></div><a class="btn-secondary" href="{{ route('management.requests') }}">متابعة الطلبات</a></div>
<section class="system-card stack"><form method="GET" class="filter-grid"><div class="field"><label for="from">من تاريخ إنشاء الطلب</label><x-date-picker id="from" name="from" :value="request('from')" :clearable="true" /></div><div class="field"><label for="to">إلى تاريخ إنشاء الطلب</label><x-date-picker id="to" name="to" :value="request('to')" :clearable="true" /></div><div class="actions"><button type="submit" class="btn-primary">تطبيق</button><a class="btn-secondary" href="{{ route('management.overview') }}">تفريغ</a></div></form><p class="muted">الفلترة حسب تاريخ إنشاء الطلب. إجمالي المراجعين المسجلين يمثل كل السجلات، والمبالغ تمثل مدفوعات الطلبات المطابقة.</p></section>
<div class="metrics">
@foreach(['total_patients'=>'إجمالي المراجعين المسجلين','patients_in_filtered_requests'=>'مراجعو الطلبات المطابقة','total_requests'=>'إجمالي الطلبات','total_collected_fees'=>'إجمالي الرسوم المحصلة (شيكل)','exempted_requests'=>'الطلبات المعفاة','total_exempted_fees'=>'قيمة الإعفاءات (شيكل)','completed_reports'=>'التقارير الصادرة','positive_results'=>'بنود فحص إيجابية معتمدة','negative_results'=>'بنود فحص سلبية معتمدة'] as $key=>$label)
<div class="metric"><small>{{ $label }}</small><strong>{{ $statistics[$key] }}</strong></div>
@endforeach
</div>
<section class="system-card stack"><h2>توزيع حالات الطلبات</h2><div class="table-wrap"><table><thead><tr><th>الحالة</th><th>العدد</th><th>متابعة</th></tr></thead><tbody>@foreach($statistics['status_counts'] as $status=>$count)<tr><td><x-status :value="$status" /></td><td>{{ $count }}</td><td><a class="btn-secondary" href="{{ route('management.requests',array_filter(['status'=>$status,'from'=>request('from'),'to'=>request('to')])) }}">عرض</a></td></tr>@endforeach</tbody></table></div></section>
@endsection
