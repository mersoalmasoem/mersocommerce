<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShippingMethod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ShippingMethodController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'all');

        $shippingMethods = ShippingMethod::query()
            ->withCount('orders')
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('courier_name', 'like', "%{$search}%")
                    ->orWhere('service_name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            }))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.shipping-methods.index', [
            'shippingMethods' => $shippingMethods,
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.shipping-methods.create', [
            'shippingMethod' => new ShippingMethod,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateShippingMethod($request);

        $shippingMethod = DB::transaction(fn () => ShippingMethod::create([
            ...$validated,
            'is_active' => $request->boolean('is_active'),
        ]));

        return redirect()->route('admin.shipping-methods.edit', $shippingMethod)
            ->with('success', "Metode pengiriman {$shippingMethod->name} berhasil ditambahkan.");
    }

    public function edit(ShippingMethod $shippingMethod): View
    {
        $shippingMethod->loadCount('orders');

        return view('admin.shipping-methods.edit', compact('shippingMethod'));
    }

    public function update(Request $request, ShippingMethod $shippingMethod): RedirectResponse
    {
        $validated = $this->validateShippingMethod($request, $shippingMethod);

        if ($shippingMethod->orders()->exists() && $validated['code'] !== $shippingMethod->code) {
            throw ValidationException::withMessages([
                'code' => 'Kode metode yang sudah digunakan pesanan tidak dapat diubah.',
            ]);
        }

        DB::transaction(function () use ($shippingMethod, $validated, $request) {
            $shippingMethod->fill([
                ...$validated,
                'is_active' => $request->boolean('is_active'),
            ]);

            $shippingMethod->save();
        });

        return redirect()->route('admin.shipping-methods.edit', $shippingMethod)
            ->with('success', "Metode pengiriman {$shippingMethod->name} berhasil diperbarui.");
    }

    public function destroy(ShippingMethod $shippingMethod): RedirectResponse
    {
        if ($shippingMethod->orders()->exists()) {
            return redirect()->route('admin.shipping-methods.index')
                ->with('error', "Metode pengiriman {$shippingMethod->name} sudah digunakan pesanan dan tidak dapat dihapus. Nonaktifkan saja metode ini agar riwayat transaksi tetap aman.");
        }

        DB::transaction(fn () => $shippingMethod->delete());

        return redirect()->route('admin.shipping-methods.index')
            ->with('success', "Metode pengiriman {$shippingMethod->name} berhasil dihapus.");
    }

    public function toggleActive(ShippingMethod $shippingMethod): RedirectResponse
    {
        $shippingMethod->update(['is_active' => ! $shippingMethod->is_active]);

        $status = $shippingMethod->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.shipping-methods.index')
            ->with('success', "Metode pengiriman {$shippingMethod->name} berhasil {$status}.");
    }

    /**
     * @return array<string, mixed>
     */
    private function validateShippingMethod(Request $request, ?ShippingMethod $shippingMethod = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:[_-][a-z0-9]+)*$/', Rule::unique('shipping_methods', 'code')->ignore($shippingMethod?->id)],
            'courier_name' => ['nullable', 'string', 'max:255'],
            'service_name' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'cost' => ['required', 'numeric', 'min:0', 'max:999999999'],
            'estimated_delivery' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'code.regex' => 'Kode hanya boleh berisi huruf kecil, angka, garis bawah, atau tanda hubung.',
            'cost.min' => 'Tarif pengiriman tidak boleh kurang dari 0.',
        ]);
    }
}
