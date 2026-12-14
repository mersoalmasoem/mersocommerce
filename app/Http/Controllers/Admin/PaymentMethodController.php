<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\PaymentMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PaymentMethodController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $type = $request->input('type', 'all');
        $status = $request->input('status', 'all');

        $paymentMethods = PaymentMethod::query()
            ->withCount('orders')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('bank_name', 'like', "%{$search}%");
            }))
            ->when(array_key_exists($type, PaymentMethod::TYPES), fn ($query) => $query->where('type', $type))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.payment-methods.index', [
            'paymentMethods' => $paymentMethods,
            'search' => $search,
            'selectedType' => $type,
            'selectedStatus' => $status,
            'types' => PaymentMethod::TYPES,
        ]);
    }

    public function create(): View
    {
        return view('admin.payment-methods.create', [
            'paymentMethod' => new PaymentMethod,
            'types' => PaymentMethod::TYPES,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validatePaymentMethod($request);

        $imagePath = $this->storeQrisImage($request);

        try {
            $this->assertActiveConfiguration($validated, $imagePath);

            $paymentMethod = DB::transaction(fn () => PaymentMethod::create([
                ...$this->normalizeForType($validated, $imagePath, null),
                'is_active' => $request->boolean('is_active'),
            ]));
        } catch (\Throwable $e) {
            $this->deleteUploadedImage($imagePath);
            throw $e;
        }

        return redirect()->route('admin.payment-methods.edit', $paymentMethod)
            ->with('success', "Metode pembayaran {$paymentMethod->name} berhasil ditambahkan.");
    }

    public function edit(PaymentMethod $paymentMethod): View
    {
        $paymentMethod->loadCount('orders');

        return view('admin.payment-methods.edit', [
            'paymentMethod' => $paymentMethod,
            'types' => PaymentMethod::TYPES,
        ]);
    }

    public function update(Request $request, PaymentMethod $paymentMethod): RedirectResponse
    {
        $validated = $this->validatePaymentMethod($request, $paymentMethod);

        if ($paymentMethod->orders()->exists() && $validated['code'] !== $paymentMethod->code) {
            throw ValidationException::withMessages([
                'code' => 'Kode metode yang sudah digunakan pesanan tidak dapat diubah.',
            ]);
        }

        $oldImagePath = $paymentMethod->qris_image;
        $newImagePath = $this->storeQrisImage($request);

        try {
            $this->assertActiveConfiguration($validated, $newImagePath ?? $oldImagePath);

            DB::transaction(function () use ($paymentMethod, $validated, $newImagePath, $request) {
                $paymentMethod->fill([
                    ...$this->normalizeForType($validated, $newImagePath, $paymentMethod->qris_image),
                    'is_active' => $request->boolean('is_active'),
                ]);

                $paymentMethod->save();
            });
        } catch (\Throwable $e) {
            $this->deleteUploadedImage($newImagePath);
            throw $e;
        }

        // File QRIS lama hanya dihapus setelah update berhasil dan tidak dipakai snapshot pesanan mana pun.
        if ($newImagePath && $oldImagePath && $oldImagePath !== $newImagePath) {
            $this->deleteQrisImageIfUnused($oldImagePath);
        } elseif (($validated['type'] ?? null) !== PaymentMethod::TYPE_QRIS && $oldImagePath) {
            $this->deleteQrisImageIfUnused($oldImagePath);
        }

        return redirect()->route('admin.payment-methods.edit', $paymentMethod)
            ->with('success', "Metode pembayaran {$paymentMethod->name} berhasil diperbarui.");
    }

    public function destroy(PaymentMethod $paymentMethod): RedirectResponse
    {
        if ($paymentMethod->orders()->exists()) {
            return redirect()->route('admin.payment-methods.index')
                ->with('error', "Metode pembayaran {$paymentMethod->name} sudah digunakan pesanan dan tidak dapat dihapus. Nonaktifkan saja metode ini agar riwayat transaksi tetap aman.");
        }

        $imagePath = $paymentMethod->qris_image;

        DB::transaction(fn () => $paymentMethod->delete());

        $this->deleteQrisImageIfUnused($imagePath);

        return redirect()->route('admin.payment-methods.index')
            ->with('success', "Metode pembayaran {$paymentMethod->name} berhasil dihapus.");
    }

    public function toggleActive(PaymentMethod $paymentMethod): RedirectResponse
    {
        if (! $paymentMethod->is_active && ! $paymentMethod->is_configured) {
            return redirect()->route('admin.payment-methods.index')
                ->with('error', "Metode pembayaran {$paymentMethod->name} belum lengkap konfigurasinya dan tidak dapat diaktifkan. Lengkapi dulu melalui Edit.");
        }

        $paymentMethod->update(['is_active' => ! $paymentMethod->is_active]);

        $status = $paymentMethod->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.payment-methods.index')
            ->with('success', "Metode pembayaran {$paymentMethod->name} berhasil {$status}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validatePaymentMethod(Request $request, ?PaymentMethod $paymentMethod = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:[_-][a-z0-9]+)*$/', Rule::unique('payment_methods', 'code')->ignore($paymentMethod?->id)],
            'type' => ['required', 'string', Rule::in(array_keys(PaymentMethod::TYPES))],
            'description' => ['nullable', 'string', 'max:2000'],
            'bank_name' => ['nullable', 'string', 'max:255'],
            'account_number' => ['nullable', 'string', 'max:64'],
            'account_name' => ['nullable', 'string', 'max:255'],
            'instructions' => ['nullable', 'string', 'max:5000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
            'qris_image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'qris_image.image' => 'Berkas yang diunggah harus berupa gambar.',
            'qris_image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'qris_image.max' => 'Ukuran gambar tidak boleh melebihi 10 MB.',
            'code.regex' => 'Kode hanya boleh berisi huruf kecil, angka, garis bawah, atau tanda hubung.',
        ]);
    }

    /**
     * Metode yang disimpan dalam keadaan aktif wajib memenuhi persyaratan
     * konfigurasi sesuai jenisnya; metode belum lengkap hanya boleh nonaktif.
     *
     * @param  array<string, mixed>  $validated
     */
    private function assertActiveConfiguration(array $validated, ?string $qrisImagePath): void
    {
        if (empty($validated['is_active'])) {
            return;
        }

        $candidate = new PaymentMethod([
            'type' => $validated['type'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'account_name' => $validated['account_name'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'qris_image' => $qrisImagePath,
            'is_active' => true,
        ]);
        $candidate->code = $validated['code'] ?? null;

        if ($candidate->is_configured) {
            return;
        }

        $errors = match ($candidate->effective_type) {
            PaymentMethod::TYPE_BANK_TRANSFER => array_filter([
                'bank_name' => empty($validated['bank_name'] ?? null) ? 'Nama bank wajib diisi untuk metode transfer bank yang aktif.' : null,
                'account_number' => empty($validated['account_number'] ?? null) ? 'Nomor rekening wajib diisi untuk metode transfer bank yang aktif.' : null,
                'account_name' => empty($validated['account_name'] ?? null) ? 'Nama pemilik rekening wajib diisi untuk metode transfer bank yang aktif.' : null,
            ]),
            PaymentMethod::TYPE_QRIS => [
                'qris_image' => 'Gambar QRIS wajib diunggah untuk metode QRIS yang aktif.',
            ],
            PaymentMethod::TYPE_E_WALLET => array_filter([
                'account_number' => empty($validated['account_number'] ?? null) ? 'Nomor akun e-wallet wajib diisi untuk metode e-wallet yang aktif.' : null,
                'account_name' => empty($validated['account_name'] ?? null) ? 'Nama pemilik akun e-wallet wajib diisi untuk metode e-wallet yang aktif.' : null,
            ]),
            default => [
                'instructions' => 'Instruksi pembayaran wajib diisi dan tidak boleh berisi penanda belum dikonfigurasi untuk metode yang aktif.',
            ],
        };

        throw ValidationException::withMessages($errors !== [] ? $errors : [
            'instructions' => 'Konfigurasi metode pembayaran belum lengkap untuk diaktifkan.',
        ]);
    }

    /**
     * Kosongkan field yang tidak relevan dengan jenis terpilih dan tetapkan
     * path gambar QRIS efektif (baru, lama, atau null).
     *
     * @param  array<string, mixed>  $validated
     * @return array<string, mixed>
     */
    private function normalizeForType(array $validated, ?string $newImagePath, ?string $currentImagePath): array
    {
        $type = $validated['type'];

        $normalized = array_merge($validated, [
            'bank_name' => $validated['bank_name'] ?? null,
            'account_number' => $validated['account_number'] ?? null,
            'account_name' => $validated['account_name'] ?? null,
            'instructions' => $validated['instructions'] ?? null,
            'description' => $validated['description'] ?? null,
            'sort_order' => $validated['sort_order'] ?? 0,
            'qris_image' => $type === PaymentMethod::TYPE_QRIS ? ($newImagePath ?? $currentImagePath) : null,
        ]);

        if ($type !== PaymentMethod::TYPE_BANK_TRANSFER) {
            $normalized['bank_name'] = null;
        }

        if (! in_array($type, [PaymentMethod::TYPE_BANK_TRANSFER, PaymentMethod::TYPE_E_WALLET], true)) {
            $normalized['account_number'] = null;
            $normalized['account_name'] = null;
        }

        return $normalized;
    }

    private function storeQrisImage(Request $request): ?string
    {
        if (! $request->hasFile('qris_image')) {
            return null;
        }

        return $request->file('qris_image')->store('payment-methods', 'public');
    }

    /**
     * Hapus file QRIS milik metode hanya bila tidak dipakai snapshot pesanan mana pun.
     * Salinan snapshot selalu berada di folder payment-qris/ dan tidak pernah menjadi target di sini.
     */
    private function deleteQrisImageIfUnused(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        if (str_starts_with($path, 'payment-qris/')) {
            return;
        }

        if (Order::query()->where('qris_image', $path)->exists()) {
            return;
        }

        Storage::disk('public')->delete($path);
    }

    private function deleteUploadedImage(?string $path): void
    {
        if ($path && ! str_starts_with($path, 'payment-qris/')) {
            Storage::disk('public')->delete($path);
        }
    }
}
