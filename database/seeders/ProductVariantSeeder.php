<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ProductVariantSeeder extends Seeder
{
    /**
     * Definisi varian seed — juga dipakai ProductSeeder untuk mengetahui
     * produk mana yang memiliki varian (bucket stok utamanya tidak operasional).
     *
     * @return array<int, array{0: string, 1: ?string, 2: ?string, 3: string, 4: ?int, 5: int}>
     */
    public static function definitions(): array
    {
        // [slug produk, ukuran, warna, sku varian, harga khusus (null = harga produk), stok]
        return [
            // Kaos MERSO Signature — variasi ukuran, XL punya harga khusus
            ['kaos-merso-signature', 'S', null, 'MRS-APR-001-S', null, 10],
            ['kaos-merso-signature', 'M', null, 'MRS-APR-001-M', null, 15],
            ['kaos-merso-signature', 'L', null, 'MRS-APR-001-L', 95000, 8],
            ['kaos-merso-signature', 'XL', null, 'MRS-APR-001-XL', 99000, 6],

            // Hoodie Navy MERSO — ukuran + warna Navy, XL habis
            ['hoodie-navy-merso', 'M', 'Navy', 'MRS-APR-002-M-NVY', null, 10],
            ['hoodie-navy-merso', 'L', 'Navy', 'MRS-APR-002-L-NVY', 195000, 5],
            ['hoodie-navy-merso', 'XL', 'Navy', 'MRS-APR-002-XL-NVY', 195000, 0],

            // Topi Baseball MERSO — variasi warna saja
            ['topi-baseball-merso', null, 'Navy', 'MRS-AKS-001-NVY', null, 12],
            ['topi-baseball-merso', null, 'Putih', 'MRS-AKS-001-PTH', null, 7],
            ['topi-baseball-merso', null, 'Biru', 'MRS-AKS-001-BIR', 60000, 0],

            // Tumbler MERSO 600ml — variasi warna
            ['tumbler-merso-600ml', null, 'Navy', 'MRS-TUM-001-NVY', null, 20],
            ['tumbler-merso-600ml', null, 'Putih', 'MRS-TUM-001-PTH', null, 9],
        ];
    }

    public function run(): void
    {
        $stockMovements = app(StockMovementService::class);

        DB::transaction(function () use ($stockMovements) {
            foreach (self::definitions() as [$productSlug, $size, $color, $sku, $price, $stock]) {
                $product = Product::where('slug', $productSlug)->first();

                if (! $product) {
                    continue;
                }

                $existing = ProductVariant::where('sku', $sku)->first();

                if ($existing) {
                    // Data katalog diperbarui seeder, tetapi stok berjalan tidak pernah ditimpa.
                    $existing->update([
                        'product_id' => $product->id,
                        'size' => $size,
                        'color' => $color,
                        'sku' => $sku,
                        'price' => $price,
                        'is_active' => true,
                    ]);

                    continue;
                }

                $variant = ProductVariant::create([
                    'product_id' => $product->id,
                    'size' => $size,
                    'color' => $color,
                    'sku' => $sku,
                    'price' => $price,
                    'stock' => 0,
                    'is_active' => true,
                ]);

                if ($stock > 0) {
                    $stockMovements->applyToVariant(
                        $variant->id,
                        $stock,
                        StockMovement::TYPE_OPENING_BALANCE,
                        'Stok awal varian dari seeder',
                    );
                }
            }
        });
    }
}
