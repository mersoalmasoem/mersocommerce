<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        if (! Auth::attempt($validated, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi salah.',
            ]);
        }

        // Customer tidak boleh masuk ke area admin, meskipun kredensialnya benar.
        if (! $request->user()->isAdmin()) {
            Auth::logout();

            throw ValidationException::withMessages([
                'email' => 'Akun ini bukan akun admin dan tidak memiliki akses ke dashboard admin.',
            ]);
        }

        $request->session()->regenerate();
        RateLimiter::clear($this->limiterKey($request));

        return redirect()->intended(route('admin.dashboard'))
            ->with('success', 'Berhasil masuk ke dashboard admin MERSO.');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'Berhasil keluar dari dashboard admin.');
    }

    private function limiterKey(Request $request): string
    {
        return strtolower(trim((string) $request->input('email', ''))).'|'.$request->ip();
    }
}
