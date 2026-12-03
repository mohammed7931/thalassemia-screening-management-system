@extends('layouts.app')
@section('title', 'كشف المراجعين')
@section('content')
    <div class="page-head"><div><h1 class="page-title">كشف المراجعين</h1><p class="page-subtitle">استعراض بيانات المراجعين المسجلين في النظام</p></div><a class="btn-primary" href="{{ route('dashboard') }}">التسجيل والبحث</a></div>
    <livewire:registration.patient-list />
@endsection
