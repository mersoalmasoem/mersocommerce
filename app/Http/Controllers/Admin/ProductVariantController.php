<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductVariantController extends Controller
{
    public function __construct(private readonly StockMovementService $stockMovements) {}

    public function index(Product $product): View
    {
        $variants = $product->variants()->orderBy('id')->get();

        return view('admin.products.variants', compact('product', 'variants'));
    }

    public function store(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateVariant($request);

        DB::transaction(function () use ($product, $validated, $request) {
            $attributes = $validated;
            unset($attributes['stock'], $attributes['stock_reason']);

            $variant = $product->variants()->create([
                ...$attributes,
                'sku' => strtoupper(trim($validated['sku'])),
                'stock' => 0,
                'is_active' => $request->boolean('is_active', true),
            ]);

            if ((int) $validated['stock'] > 0) {
                $this->stockMovements->applyToVariant(
                    $variant->id,
                    (int) $validated['stock'],
                    StockMovement::TYPE_OPENING_BALANCE,
                    'Stok awal varian baru',
                    $request->user(),
                );
            }
        });

        return redirect()->route('admin.products.variants.index', $product->slug)
            ->with('success', 'Varian produk berhasil ditambahkan.');
    }

    public function update(Request $request, Product $product, ProductVariant $variant): RedirectResponse
    {
        $this->ensureVariantBelongsToProduct($product, $variant);
        $validated = $this->validateVariant($request, $variant);

        $targetStock = (int) $validated['stock'];

        DB::transaction(function () use ($product, $variant, $validated, $request, $targetStock) {
            // Kunci produk lalu varian (urutan konsisten dengan checkout & service):
            // delta dihitung terhadap stok aktual di database, bukan nilai form.
            Product::query()->lockForUpdate()->findOrFail($product->id);
            $lockedVariant = ProductVariant::query()->lockForUpdate()->findOrFail($variant->id);
            $currentStock = (int) $lockedVariant->stock;

            $attributes = $validated;
            unset($attributes['stock'], $attributes['stock_reason']);

            $lockedVariant->update([
                ...$attributes,
                'sku' => strtoupper(trim($validated['sku'])),
                'is_active' => $request->boolean('is_active'),
            ]);

            if ($targetStock !== $currentStock) {
                $reason = trim((string) ($validated['stock_reason'] ?? ''));

                if ($reason === '') {
                    throw ValidationException::withMessages([
                        'stock_reason' => 'Alasan perubahan stok wajib diisi.',
                    ]);
                }

                $this->stockMovements->applyToVariant(
                    $lockedVariant->id,
                    $targetStock - $currentStock,
                    StockMovement::TYPE_ADJUSTMENT,
                    $reason,
                    $request->user(),
                );
            }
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
            'stock_reason' => ['nullable', 'string', 'max:500'],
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
