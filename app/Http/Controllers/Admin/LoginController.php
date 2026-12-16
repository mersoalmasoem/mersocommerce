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
    public function create(Request $request): View|RedirectResponse
    {
        // Tanpa middleware guest, sesi Super Admin yang masih aktif langsung
        // diarahkan ke dashboard; sesi customer lama tetap dapat membuka form
        // untuk beralih (switch) menjadi Super Admin.
        if ($request->user()?->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $previousUser = $request->user();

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

        // Berhasil attempt sebagai Super Admin mengganti identitas sesi yang
        // lama (mis. customer) menjadi Super Admin; bersihkan penanda keranjang
        // sesi lama agar tidak terbawa ke sesi Super Admin.
        if ($previousUser && $previousUser->isNot($request->user())) {
            $request->session()->forget('cart_id');
        }

        $request->session()->regenerate();
        RateLimiter::clear($this->limiterKey($request));

        // Intended URL halaman pelanggan (mis. /account atau /checkout) tidak
        // boleh membawa Super Admin ke halaman pelanggan; hanya intended di
        // bawah /admin (termasuk deep-link seperti /admin/products) yang
        // dihormati, selain itu fallback ke dashboard admin.
        $intended = $request->session()->pull('url.intended');
        $intendedPath = $intended ? parse_url($intended, PHP_URL_PATH) : null;

        if (is_string($intendedPath) && ($intendedPath === '/admin' || str_starts_with($intendedPath, '/admin/'))) {
            return redirect()->to($intended)
                ->with('success', 'Berhasil masuk ke dashboard admin MERSO.');
        }

        return redirect()->route('admin.dashboard')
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
