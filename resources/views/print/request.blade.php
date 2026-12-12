@extends('print.layout')
@section('title','طلب فحص الثلاسيميا')
@section('body')
<section class="stack"><h3>بيانات طلب الفحص</h3><dl class="details-grid"><div><dt>رقم الطلب</dt><dd><bdi>{{ $screening->request_number }}</bdi></dd></div><div><dt>تاريخ الطلب</dt><dd>{{ $screening->created_at->format('Y-m-d H:i') }}</dd></div><div><dt>الفحص المطلوب</dt><dd>Thalassemia</dd></div><div><dt>رسوم الفحص</dt><dd>{{ $screening->fee }} شيكل</dd></div><div><dt>نسبة الإعفاء</dt><dd>{{ $screening->exemption_percent }}%</dd></div><div><dt>المبلغ المحصل</dt><dd>{{ $screening->payment?->amount ?? '—' }} شيكل</dd></div><div><dt>التسوية المالية</dt><dd>{{ $screening->payment?->confirmed_at?->format('Y-m-d H:i') ?? '—' }}</dd></div><div><dt>تاريخ الاعتماد</dt><dd>{{ $screening->approved_at?->format('Y-m-d H:i') }}</dd></div></dl></section>
<div class="signature"><div>توقيع موظف التسجيل</div><div>ختم المؤسسة</div></div>
@endsection
