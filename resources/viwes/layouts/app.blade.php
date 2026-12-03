<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>@yield('title', 'نظام الثلاسيميا')</title>

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    @livewireStyles
</head>

<body>

    @php
        $user = auth()->user();

        $roles = [
            'registration' => 'موظف التسجيل',
            'finance' => 'موظف المالية',
            'laboratory' => 'موظف المختبر',
            'management' => 'الإدارة',
        ];
    @endphp

    <div class="system-layout">

        <aside class="system-sidebar">

            <div class="system-brand">
                <div class="system-logo">+</div>

                <div>
                    <strong>THALASSEMIA</strong>
                    <small>Screening Management</small>
                </div>
            </div>

            <nav class="system-menu">

                <p class="menu-title">القائمة الرئيسية</p>

                <a href="{{ route('dashboard') }}"
                   class="menu-link active">

                    لوحة التحكم

                </a>

                @yield('menu')

            </nav>

            <form method="POST"
                  action="{{ route('logout') }}"
                  class="logout-form">

                @csrf

                <button type="submit" class="logout-button">
                    تسجيل الخروج
                </button>

            </form>

        </aside>

        <div class="system-workspace">

            <header class="system-header">

                <strong>
                    نظام إدارة فحوصات الثلاسيميا
                </strong>

                <div class="system-profile">

                    <div class="profile-avatar">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>

                    <div>
                        <strong>{{ $user->name }}</strong>

                        <small>
                            {{ $roles[$user->role] ?? $user->role }}
                        </small>
                    </div>

                </div>

            </header>

            <main class="system-content">

                @yield('content')

            </main>

        </div>

    </div>

    @livewireScripts

</body>
</html>