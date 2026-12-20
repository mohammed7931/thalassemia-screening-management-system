<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Support\StaffRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AuthController extends Controller
{
    public function status(Request $request)
    {
        abort_unless($request->expectsJson(), 404);
        $user = $request->user();
        return response()->json([
            'user' => $user?->id,
            'role' => $user?->role,
            'token' => csrf_token(),
            'lifetime' => config('session.lifetime') * 60,
        ]);
    }

    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => 'required|email',
            'password' => 'required|string',
        ]);

        if (!Auth::attempt($credentials)) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'تعذّر تسجيل الدخول. تحقق من كلمة المرور وصلاحية الحساب.'], 422);
            }
            return back()->withErrors([
                'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
            ])->onlyInput('email');
        }

        if (!in_array(Auth::user()->role, StaffRole::ALL, true)) {
            Auth::logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            if ($request->expectsJson()) {
                return response()->json(['message' => 'تعذّر تسجيل الدخول. تحقق من كلمة المرور وصلاحية الحساب.'], 422);
            }
            return back()->withErrors([
                'email' => 'لا تملك صلاحية الدخول إلى النظام.',
            ]);
        }

        $request->session()->regenerate();

        if ($request->expectsJson()) {
            return $this->status($request);
        }

        return redirect()->route('dashboard');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }
}