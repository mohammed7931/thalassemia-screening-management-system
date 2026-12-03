<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>تسجيل الدخول | نظام الثلاسيميا</title>


    <style>
        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            font-family: "Segoe UI", Tahoma, Arial, sans-serif;
            color: #171717;
            background: #ffffff;
        }

        .login-container {
            display: grid;
            grid-template-columns: 1fr 1fr;
            min-height: 100vh;
        }

        .brand-panel {
            background: #171717;
            color: #ffffff;
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding: 60px;
            gap: 20px;
        }

        .logo {
            width: 65px;
            height: 65px;
            border-radius: 12px;
            background: #facc15;
            color: #171717;
            display: grid;
            place-items: center;
            font-size: 38px;
            font-weight: bold;
        }

        .brand-panel h1 {
            font-size: 36px;
            font-weight: bold;
        }

        .brand-panel p {
            color: #facc15;
        }

        .login-panel {
            display: flex;
            justify-content: center;
            align-items: center;
            padding: 30px;
        }

        .login-box {
            width: 100%;
            max-width: 400px;
        }

        h2 {
            font-size: 30px;
            font-weight: bold;
        }

        .subtitle {
            color: #737373;
            margin-bottom: 30px;
        }

        .field {
            margin-bottom: 20px;
        }

        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
        }

        input {
            width: 100%;
            padding: 13px;
            border: 1px solid #d4d4d4;
            border-radius: 8px;
            background: white;
        }

        input:focus {
            outline: 2px solid #facc15;
            border-color: #facc15;
        }

        .login-button {
            width: 100%;
            padding: 14px;
            background: #facc15;
            color: #171717;
            font-weight: bold;
            border-radius: 8px;
            cursor: pointer;
        }

        .login-button:hover {
            background: #eab308;
        }

        .error {
            background: #fef2f2;
            color: #b91c1c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .toggle {
            font-size: 13px;
            color: #525252;
            cursor: pointer;
            margin-top: 8px;
        }

        .footer {
            text-align: center;
            color: #737373;
            font-size: 13px;
            margin-top: 25px;
        }

        @media (max-width: 768px) {
            .login-container {
                grid-template-columns: 1fr;
            }

            .brand-panel {
                padding: 30px;
            }

            .brand-panel h1 {
                font-size: 25px;
            }
        }
    </style>
</head>

<body>

<div class="login-container">

    <section class="brand-panel">

        <div class="logo">+</div>

        <h1>نظام إدارة فحوصات الثلاسيميا</h1>

        <p>Thalassemia Screening Management System</p>

    </section>

    <section class="login-panel">

        <div class="login-box">

            <h2>تسجيل الدخول</h2>

            <p class="subtitle">
                أدخل بيانات حسابك الوظيفي
            </p>

            @if ($errors->any())
                <div class="error" role="alert">
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('login.submit') }}">

                @csrf

                <div class="field">

                    <label for="email">البريد الإلكتروني</label>

                    <input
                        type="email"
                        id="email"
                        name="email"
                        value="{{ old('email') }}"
                        placeholder="name@institution.org"
                        autocomplete="username"
                        dir="ltr"
                        required
                        autofocus
                    >

                </div>

                <div class="field">

                    <label for="password">كلمة المرور</label>

                    <input
                        type="password"
                        id="password"
                        name="password"
                        placeholder="••••••••"
                        autocomplete="current-password"
                        dir="ltr"
                        required
                    >

                    <button
                        type="button"
                        class="toggle"
                        onclick="togglePassword(this)"
                    >
                        إظهار كلمة المرور
                    </button>

                </div>

                <button type="submit" class="login-button">
                    تسجيل الدخول
                </button>

            </form>

            <div class="footer">
                للموظفين المخولين فقط
            </div>

        </div>

    </section>

</div>

<script>
    function togglePassword(button) {
        const password = document.getElementById('password');
        const hidden = password.type === 'password';

        password.type = hidden ? 'text' : 'password';

        button.textContent = hidden
            ? 'إخفاء كلمة المرور'
            : 'إظهار كلمة المرور';
    }
</script>

</body>
</html>