<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\CartService;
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
        return view('auth.login');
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

        $request->session()->regenerate();
        RateLimiter::clear($this->limiterKey($request));

        // Gabungkan keranjang session guest ke keranjang database milik user.
        app(CartService::class)->currentCart();

        $intended = $request->session()->pull('url.intended');
        $intendedPath = $intended ? parse_url($intended, PHP_URL_PATH) : null;

        // Intended URL area admin hanya berlaku untuk akun admin; customer diarahkan ke akun pelanggan.
        if ($intended && ! (is_string($intendedPath) && str_starts_with($intendedPath, '/admin') && ! $request->user()->isAdmin())) {
            return redirect()->to($intended)
                ->with('success', 'Berhasil masuk. Selamat datang kembali di MERSO!');
        }

        return redirect()->route('account')
            ->with('success', 'Berhasil masuk. Selamat datang kembali di MERSO!');
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('home')
            ->with('success', 'Berhasil keluar. Sampai jumpa lagi!');
    }

    private function limiterKey(Request $request): string
    {
        return strtolower(trim((string) $request->input('email', ''))).'|'.$request->ip();
    }
}
