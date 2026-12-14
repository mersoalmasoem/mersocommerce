<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Satu-satunya jalur perubahan stok yang mencatat ledger.
 *
 * Selalu dipanggil di dalam transaksi pemanggil bila sudah ada; bila belum ada
 * transaksi aktif, service membuka satu transaksi sendiri agar perubahan stok
 * dan baris ledger atomik. Tidak pernah membuka transaksi bersarang yang baru
 * di dalam transaksi yang sudah ada.
 *
 * Setiap pergerakan hanya menyentuh satu bucket: stok utama produk (khusus
 * produk tanpa varian) atau stok satu varian — tidak pernah keduanya.
 */
class StockMovementService
{
    /**
     * Ubah stok utama produk tanpa varian sebesar $delta (bertanda).
     */
    public function applyToProduct(int $productId, int $delta, string $type, ?string $reason = null, ?User $actor = null, ?Order $order = null): StockMovement
    {
        $this->assertValidDeltaAndType($delta, $type);

        return $this->withinTransaction(function () use ($productId, $delta, $type, $reason, $actor, $order) {
            $product = Product::query()->lockForUpdate()->find($productId);

            if (! $product) {
                throw ValidationException::withMessages([
                    'stock' => 'Produk tidak ditemukan.',
                ]);
            }

            if ($product->variants()->exists()) {
                throw ValidationException::withMessages([
                    'stock' => 'Produk memiliki varian; pergerakan stok harus dicatat pada bucket varian yang bersangkutan, bukan stok utama produk.',
                ]);
            }

            return $this->applyLocked($product, null, $delta, $type, $reason, $actor, $order);
        });
    }

    /**
     * Ubah stok satu varian sebesar $delta (bertanda). Baris produk ikut dikunci
     * lebih dahulu agar urutan penguncian konsisten dengan checkout.
     */
    public function applyToVariant(int $variantId, int $delta, string $type, ?string $reason = null, ?User $actor = null, ?Order $order = null): StockMovement
    {
        $this->assertValidDeltaAndType($delta, $type);

        return $this->withinTransaction(function () use ($variantId, $delta, $type, $reason, $actor, $order) {
            // Baca product_id tanpa kunci terlebih dahulu, lalu kunci produk sebelum
            // varian — urutan penguncian yang sama dengan CheckoutService.
            $productId = ProductVariant::query()->whereKey($variantId)->value('product_id');

            if ($productId === null) {
                throw ValidationException::withMessages([
                    'stock' => 'Varian produk tidak ditemukan.',
                ]);
            }

            $product = Product::query()->lockForUpdate()->find($productId);

            $variant = ProductVariant::query()->lockForUpdate()->find($variantId);

            if (! $product) {
                throw ValidationException::withMessages([
                    'stock' => 'Produk pemilik varian tidak ditemukan.',
                ]);
            }

            return $this->applyLocked($product, $variant, $delta, $type, $reason, $actor, $order);
        });
    }

    /**
     * Terapkan perubahan pada baris yang sudah terkunci: validasi hasil,
     * simpan stok baru, lalu tulis ledger — semuanya dalam transaksi yang sama.
     */
    private function applyLocked(Product $product, ?ProductVariant $variant, int $delta, string $type, ?string $reason, ?User $actor, ?Order $order): StockMovement
    {
        $bucket = $variant ?? $product;
        $stockBefore = (int) $bucket->stock;
        $stockAfter = $stockBefore + $delta;

        if ($stockAfter < 0) {
            throw ValidationException::withMessages([
                'stock' => "Jumlah perubahan {$delta} akan membuat stok menjadi negatif (stok saat ini {$stockBefore}).",
            ]);
        }

        $bucket->update(['stock' => $stockAfter]);

        return StockMovement::create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'product_variant_id' => $variant?->id,
            'variant_sku' => $variant?->sku,
            'variant_label' => $variant ? $this->variantLabel($variant) : null,
            'type' => $type,
            'quantity_change' => $delta,
            'stock_before' => $stockBefore,
            'stock_after' => $stockAfter,
            'reason' => $reason,
            'order_id' => $order?->id,
            'order_number' => $order?->order_number,
            'user_id' => $actor?->id,
        ]);
    }

    private function assertValidDeltaAndType(int $delta, string $type): void
    {
        if ($delta === 0) {
            throw ValidationException::withMessages([
                'stock' => 'Jumlah perubahan stok tidak boleh nol.',
            ]);
        }

        if (! array_key_exists($type, StockMovement::TYPES)) {
            throw ValidationException::withMessages([
                'stock' => 'Jenis pergerakan stok tidak valid.',
            ]);
        }
    }

    private function variantLabel(ProductVariant $variant): ?string
    {
        $label = collect([
            $variant->size ? 'Ukuran '.$variant->size : null,
            $variant->color ? 'Warna '.$variant->color : null,
        ])->filter()->implode(' · ');

        return $label !== '' ? $label : null;
    }

    private function withinTransaction(Closure $callback): mixed
    {
        if (DB::transactionLevel() > 0) {
            return $callback();
        }

        return DB::transaction($callback);
    }
}
