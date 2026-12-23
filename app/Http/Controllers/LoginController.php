<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    private const MAX_ATTEMPTS = 5;

    private const LOCK_SECONDS = 300;

    public function show(): View
    {
        return view('auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $data = $request->validate(['username' => 'required|string|max:50', 'password' => 'required|string|max:200']);
        $key = 'login:'.Str::lower($data['username']).'|'.$request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            $this->fail('Terlalu banyak percobaan. Coba lagi dalam '.ceil(RateLimiter::availableIn($key) / 60).' menit.');
        }

        if (! Auth::attempt($data)) {
            RateLimiter::hit($key, self::LOCK_SECONDS);
            $this->fail('Username atau password salah.');
        }

        if (! $request->user()->is_active) {
            Auth::logout();
            $this->fail('Akun ini sudah dinonaktifkan. Hubungi manager.');
        }

        RateLimiter::clear($key);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function fail(string $message): never
    {
        throw ValidationException::withMessages(['username' => $message]);
    }
}
