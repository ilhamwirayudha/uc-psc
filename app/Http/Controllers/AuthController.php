<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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

        $emailNormalized = Str::lower(trim((string) $credentials['email']));
        $throttleKey = 'login:' . Str::transliterate($emailNormalized) . '|' . $request->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $seconds = RateLimiter::availableIn($throttleKey);
            $lockoutMessage = "Terlalu banyak percobaan login gagal. Silakan coba lagi dalam {$seconds} detik.";

            $matchedUser = User::withTrashed()->where('email', $emailNormalized)->first(['id', 'name', 'role']);
            ActivityLogger::recordExplicit(
                $matchedUser?->id,
                'keamanan',
                'auth.login_locked',
                'Login Diblokir Sementara (Rate Limit)',
                "Percobaan login untuk email {$emailNormalized} diblokir sementara selama {$seconds} detik dari IP " . ($request->ip() ?: '-') . '.',
                $request->ip(),
                [
                    'actor_name' => $matchedUser?->name ?? $emailNormalized,
                    'actor_role' => $matchedUser?->role ?? 'guest',
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]
            );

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

            $loggedUser = Auth::user();
            ActivityLogger::recordExplicit(
                $loggedUser?->id,
                'keamanan',
                'auth.login',
                'Login Berhasil',
                'Akun ' . ($loggedUser?->name ?? $emailNormalized) . ' (' . $emailNormalized . ') masuk ke sistem dari IP ' . ($request->ip() ?: '-') . '.',
                $request->ip(),
                [
                    'actor_name' => $loggedUser?->name ?? $emailNormalized,
                    'actor_role' => $loggedUser?->role ?? 'user',
                    'subject_type' => 'User',
                    'subject_id' => $loggedUser?->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]
            );

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success' => true,
                    'redirect' => url('/dashboard'),
                ]);
            }

            return redirect('/dashboard')->with('show_splash', true);
        }

        RateLimiter::hit($throttleKey, 60);

        $matchedUser = User::withTrashed()->where('email', $emailNormalized)->first(['id', 'name', 'role']);
        ActivityLogger::recordExplicit(
            $matchedUser?->id,
            'keamanan',
            'auth.login_failed',
            'Percobaan Login Gagal',
            "Percobaan login gagal untuk email {$emailNormalized} dari IP " . ($request->ip() ?: '-') . '.',
            $request->ip(),
            [
                'actor_name' => $matchedUser?->name ?? $emailNormalized,
                'actor_role' => $matchedUser?->role ?? 'guest',
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
            ]
        );

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'message' => 'Email atau password yang Anda masukkan salah.',
                'errors' => [
                    'email' => ['Email atau password yang Anda masukkan salah.'],
                ],
            ], 422);
        }

        return back()->withErrors([
            'email' => 'Email atau password yang Anda masukkan salah.',
        ])->onlyInput('email');
    }

    public function logout(Request $request)
    {
        $leavingUser = Auth::user();
        if ($leavingUser) {
            ActivityLogger::recordExplicit(
                $leavingUser->id,
                'keamanan',
                'auth.logout',
                'Logout Akun',
                'Akun ' . $leavingUser->name . ' (' . $leavingUser->email . ') keluar dari sistem (IP ' . ($request->ip() ?: '-') . ').',
                $request->ip(),
                [
                    'actor_name' => $leavingUser->name,
                    'actor_role' => $leavingUser->role,
                    'subject_type' => 'User',
                    'subject_id' => $leavingUser->id,
                    'ip_address' => $request->ip(),
                    'user_agent' => $request->userAgent(),
                ]
            );
        }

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
