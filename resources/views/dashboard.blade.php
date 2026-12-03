@extends('layouts.app')
@section('title', 'لوحة التحكم')
@section('content')
    <div class="page-head"><div><h1 class="page-title">التسجيل والمراجعين</h1><p class="page-subtitle">مرحباً بك، {{ auth()->user()->name }}</p></div><a class="btn-secondary" href="{{ route('registration.patients') }}">كشف المراجعين</a></div>
    <livewire:registration.patient-search />
@endsection
