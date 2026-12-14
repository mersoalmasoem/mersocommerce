<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    public function index(Product $product): View
    {
        $variants = $product->variants()->orderBy('id')->get();

        return view('admin.products.variants', compact('product', 'variants'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateVariant($request);

        DB::transaction(function () use ($product, $validated, $request) {
            $product->variants()->create([
                ...$validated,
                'sku' => strtoupper(trim($validated['sku'])),
                'is_active' => $request->boolean('is_active', true),
            ]);
        });

        return redirect()->route('admin.products.variants.index', $product->slug)
            ->with('success', 'Varian produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->ensureVariantBelongsToProduct($product, $variant);
        $validated = $this->validateVariant($request, $variant);

        DB::transaction(function () use ($variant, $validated, $request) {
            $variant->update([
                ...$validated,
                'sku' => strtoupper(trim($validated['sku'])),
                'is_active' => $request->boolean('is_active'),
            ]);
        });

        return redirect()->route('admin.products.variants.index', $product->slug)
            ->with('success', 'Varian produk berhasil diperbarui.');
    }

    public function toggleActive(Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->ensureVariantBelongsToProduct($product, $variant);

        $variant->update(['is_active' => ! $variant->is_active]);

        $status = $variant->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.products.variants.index', $product->slug)
            ->with('success', "Varian {$variant->sku} berhasil {$status}.");
    }

    private function validateVariant(Request $request, ?ProductVariant $variant = null): array
    {
        $validated = $request->validate([
            'size' => ['nullable', 'string', 'max:100'],
            'color' => ['nullable', 'string', 'max:100'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('product_variants', 'sku')->ignore($variant?->id)],
            'price' => ['nullable', 'integer', 'min:0'],
            'stock' => ['required', 'integer', 'min:0'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        if (empty($validated['size']) && empty($validated['color'])) {
            throw ValidationException::withMessages([
                'size' => 'Isi minimal salah satu ukuran atau warna varian.',
            ]);
        }

        $validated['size'] = $validated['size'] ?: null;
        $validated['color'] = $validated['color'] ?: null;
        $validated['price'] = $validated['price'] ?? null;

        return $validated;
    }

    private function ensureVariantBelongsToProduct(Product $product, ProductVariant $variant): void
    {
        abort_unless((int) $variant->product_id === (int) $product->id, 404);
    }
}
