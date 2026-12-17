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

    /**
     * Satu pintu login untuk semua peran. Kredensial tetap diverifikasi oleh
     * guard web yang sama; tujuan setelah login ditentukan oleh role di server.
     */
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

        // Cegah session fixation: ID sesi selalu diganti setelah attempt berhasil.
        $request->session()->regenerate();
        RateLimiter::clear($this->limiterKey($request));

        $user = $request->user();
        $intendedPath = $this->intendedPath($request);

        if ($user->isAdmin()) {
            // Sesi pelanggan yang beralih menjadi Super Admin tidak boleh
            // membawa penanda keranjang milik sesi pelanggan sebelumnya.
            if ($previousUser && $previousUser->isNot($user)) {
                $request->session()->forget('cart_id');
            }

            // Hanya intended di area admin yang dihormati untuk admin.
            if ($intendedPath !== null && $this->isAdminPath($intendedPath)) {
                return redirect()->to($intendedPath)
                    ->with('success', 'Berhasil masuk ke dashboard admin MERSO.');
            }

            return redirect()->route('admin.dashboard')
                ->with('success', 'Berhasil masuk ke dashboard admin MERSO.');
        }

        // Gabungkan keranjang session guest ke keranjang database milik user.
        app(CartService::class)->currentCart();

        // Intended URL area admin hanya berlaku untuk akun admin; customer
        // diarahkan ke halaman pelanggan.
        if ($intendedPath !== null && ! $this->isAdminPath($intendedPath)) {
            return redirect()->to($intendedPath)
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

    /** Path intended yang aman: hanya URL lokal, tanpa host luar (cegah open redirect). */
    private function intendedPath(Request $request): ?string
    {
        $intended = $request->session()->pull('url.intended');

        if (! is_string($intended) || $intended === '') {
            return null;
        }

        $host = parse_url($intended, PHP_URL_HOST);

        if (is_string($host) && $host !== '' && $host !== $request->getHost()) {
            return null;
        }

        $path = parse_url($intended, PHP_URL_PATH);

        if (! is_string($path) || $path === '') {
            return null;
        }

        $query = parse_url($intended, PHP_URL_QUERY);

        return is_string($query) && $query !== '' ? $path.'?'.$query : $path;
    }

    private function isAdminPath(string $path): bool
    {
        return $path === '/admin' || str_starts_with($path, '/admin/');
    }

    private function limiterKey(Request $request): string
    {
        return strtolower(trim((string) $request->input('email', ''))).'|'.$request->ip();
    }
}
