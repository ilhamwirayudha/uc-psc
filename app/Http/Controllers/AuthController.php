<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $throttleKey = 'login:' . Str::transliterate(Str::lower(trim((string) $credentials['email']))) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $lockoutMessage = "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.";

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'message' => $lockoutMessage,
                    'errors' => [
                        'email' => [$lockoutMessage],
                    ],
                ], 429);
            }

            return back()->withErrors([
                'email' => $lockoutMessage,
            ])->onlyInput('email');
        }

        $remember = $request->boolean('remember');

        if (Auth::attempt($credentials, $remember)) {
            RateLimiter::clear($throttleKey);
            $request->session()->regenerate();

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'redirect' => url('/dashboard'),
                ]);
            }

            return redirect('/dashboard')->with('show_splash', true);
        }

        RateLimiter::hit($throttleKey, 60);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Email atau password yang Anda masukkan salah.',
                'errors' => [
                    'email' => ['Email atau password yang Anda masukkan salah.']
                ]
            ], 422);
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json(['success' => true, 'redirect' => route('login')])
                ->header('Clear-Site-Data', '"cache", "storage"')
                ->header('Cache-Control', 'no-cache, no-store, max-age=0, must-revalidate');
        }

        return redirect('/login')
            ->with('show_splash', true)
            ->header('Clear-Site-Data', '"cache", "storage"');
    }
}
