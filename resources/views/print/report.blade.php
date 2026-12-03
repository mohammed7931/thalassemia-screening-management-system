@extends('print.layout')
@section('title','تقرير فحص الثلاسيميا')
@section('body')
<section class="stack"><h3>بيانات الفحص</h3><dl class="details-grid"><div><dt>تاريخ سحب العينة</dt><dd>{{ $screening->sample?->collected_at?->format('Y-m-d H:i') ?? '—' }}</dd></div><div><dt>تاريخ إصدار التقرير</dt><dd>{{ $screening->report_issued_at?->format('Y-m-d H:i') ?? '—' }}</dd></div><div><dt>صادر بواسطة</dt><dd>{{ $screening->reportIssuer?->name ?? '—' }}</dd></div></dl><div class="table-wrap"><table><thead><tr><th>بند الفحص</th><th>النتيجة</th><th>الوحدة</th></tr></thead><tbody>@foreach($screening->results as $result)<tr><td>{{ $result->test_item }}</td><td>{{ \App\Support\UiLabels::result($result->result) }}</td><td>{{ $result->unit ?: '—' }}</td></tr>@endforeach</tbody></table></div></section>
<div class="signature"><div>توقيع المختبر</div><div>ختم المؤسسة</div></div>
@endsection
