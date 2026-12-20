<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'نظام الثلاسيميا')</title>
    <link rel="stylesheet" href="{{ asset('css/system.css') . '?v=' . filemtime(public_path('css/system.css')) }}">
    @livewireStyles
</head>
<body>
@php
    $user = auth()->user();
    $menus = match($user->role) {
        'registration' => ['dashboard'=>'لوحة التحكم','registration.patients'=>'كشف المراجعين','registration.requests'=>'طلبات الفحص','registration.paid'=>'الطلبات الجاهزة للاعتماد'],
        'finance' => ['finance.pending'=>'بانتظار الدفع','finance.history'=>'المدفوعات والإعفاءات'],
        'laboratory' => ['laboratory.incoming'=>'الطلبات الواردة','laboratory.work'=>'الفحوصات قيد العمل','laboratory.ready'=>'التقارير الجاهزة','laboratory.completed'=>'التقارير الصادرة'],
        'management' => ['management.overview'=>'لوحة الإحصائيات','management.requests'=>'متابعة الطلبات','management.audit'=>'سجل التدقيق'],
        default => [],
    };
@endphp
<div class="system-layout">
    <aside class="system-sidebar">
        <a href="{{ route('dashboard') }}" class="system-brand">
            <span class="system-logo">+</span><span dir="ltr"><strong>THALASSEMIA</strong><small>Screening Management</small></span>
        </a>
        <nav class="system-menu" aria-label="القائمة الرئيسية">
            <p class="menu-title">القائمة الرئيسية</p>
            @foreach($menus as $name => $label)
                <a href="{{ route($name) }}" class="menu-link {{ request()->routeIs($name) ? 'active' : '' }}" @if(request()->routeIs($name)) aria-current="page" @endif>{{ $label }}</a>
            @endforeach
        </nav>
        <form method="POST" action="{{ route('logout') }}" class="logout-form" id="staff-logout">@csrf<button type="submit" class="logout-button">تسجيل الخروج</button></form>
    </aside>
    <div class="system-workspace">
        <header class="system-header"><strong>نظام إدارة فحوصات الثلاسيميا</strong><div class="system-profile"><div class="profile-avatar">{{ mb_substr($user->name, 0, 1) }}</div><div><strong>{{ $user->name }}</strong><small>{{ \App\Support\UiLabels::ROLES[$user->role] ?? $user->role }}</small></div></div></header>
        <main class="system-content">
            @if(session('success'))<div class="notice notice-success" role="status">{{ session('success') }}</div>@endif
            @if(session('error'))<div class="notice notice-error" role="alert">{{ session('error') }}</div>@endif
            @if($errors->any())<div class="notice notice-error" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
            @yield('content')
        </main>
    </div>
</div>
<script src="{{ asset('js/date-picker.js') . '?v=' . filemtime(public_path('js/date-picker.js')) }}"></script>
<x-session-prompt />
@livewireScripts
<script src="{{ asset('js/staff.js') . '?v=' . filemtime(public_path('js/staff.js')) }}" defer></script>
</body>
</html>
