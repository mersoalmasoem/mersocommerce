<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockMovementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use LogicException;
use ReflectionMethod;
use RuntimeException;
use Tests\TestCase;

class StockMovementTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    private StockMovementService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Apparel', 'slug' => 'apparel', 'is_active' => true]);
        $this->service = app(StockMovementService::class);
    }

    private function makeProduct(array $overrides = []): Product
    {
        return Product::create(array_merge([
            'category_id' => $this->category->id,
            'name' => 'Produk Uji',
            'slug' => 'produk-uji-'.uniqid(),
            'sku' => 'SKU-UJI-'.uniqid(),
            'price' => 10000,
            'stock' => 10,
            'is_active' => true,
        ], $overrides));
    }

    private function makeVariant(Product $product, array $overrides = []): ProductVariant
    {
        return ProductVariant::create(array_merge([
            'product_id' => $product->id,
            'size' => 'L',
            'color' => 'Navy',
            'sku' => 'SKU-VAR-'.uniqid(),
            'price' => null,
            'stock' => 5,
            'is_active' => true,
        ], $overrides));
    }

    private function runOpeningBackfill(): void
    {
        DB::table('stock_movements')->delete();

        $migration = require database_path('migrations/2026_12_11_000021_create_stock_movements_table.php');
        $method = new ReflectionMethod($migration, 'backfillOpeningBalances');
        $method->setAccessible(true);
        $method->invoke($migration);
    }

    public function test_opening_backfill_creates_product_bucket_for_product_without_variants(): void
    {
        $product = $this->makeProduct(['name' => 'Tanpa Varian', 'sku' => 'SKU-NOVAR', 'stock' => 40]);

        $this->runOpeningBackfill();

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();

        $this->assertSame('opening_balance', $movement->type);
        $this->assertNull($movement->product_variant_id);
        $this->assertSame(40, $movement->quantity_change);
        $this->assertSame(0, $movement->stock_before);
        $this->assertSame(40, $movement->stock_after);
        $this->assertSame('Tanpa Varian', $movement->product_name);
        $this->assertSame('SKU-NOVAR', $movement->product_sku);
    }

    public function test_opening_backfill_creates_variant_buckets_and_no_main_bucket_for_variant_products(): void
    {
        $product = $this->makeProduct(['name' => 'Dengan Varian', 'sku' => 'SKU-VARPROD', 'stock' => 99]);
        $variantInStock = $this->makeVariant($product, ['sku' => 'SKU-VAR-A', 'stock' => 7]);
        $this->makeVariant($product, ['sku' => 'SKU-VAR-ZERO', 'stock' => 0]);

        $this->runOpeningBackfill();

        $movements = StockMovement::where('product_id', $product->id)->get();

        // Hanya varian berisi stok yang mendapat opening balance; stok utama produk ber-varian tidak dicatat.
        $this->assertCount(1, $movements);
        $this->assertSame($variantInStock->id, $movements->first()->product_variant_id);
        $this->assertSame('SKU-VAR-A', $movements->first()->variant_sku);
        $this->assertSame('Ukuran L · Warna Navy', $movements->first()->variant_label);
        $this->assertSame(7, $movements->first()->quantity_change);
        $this->assertSame(7, $movements->first()->stock_after);
    }

    public function test_opening_backfill_skips_zero_stock_buckets(): void
    {
        $zeroProduct = $this->makeProduct(['name' => 'Stok Nol', 'stock' => 0]);

        $this->runOpeningBackfill();

        $this->assertDatabaseMissing('stock_movements', ['product_id' => $zeroProduct->id]);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_positive_and_negative_deltas_record_before_and_after_correctly(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        $in = $this->service->applyToProduct($product->id, 5, StockMovement::TYPE_MANUAL_IN, 'Restok', null, null);
        $this->assertSame(10, $in->stock_before);
        $this->assertSame(5, $in->quantity_change);
        $this->assertSame(15, $in->stock_after);
        $this->assertSame(15, $product->refresh()->stock);

        $out = $this->service->applyToProduct($product->id, -3, StockMovement::TYPE_SALE_OUT, 'Penjualan', null, null);
        $this->assertSame(15, $out->stock_before);
        $this->assertSame(-3, $out->quantity_change);
        $this->assertSame(12, $out->stock_after);
        $this->assertSame(12, $product->refresh()->stock);
    }

    public function test_variant_movement_does_not_touch_main_product_stock(): void
    {
        $product = $this->makeProduct(['stock' => 50]);
        $variant = $this->makeVariant($product, ['stock' => 8]);

        $movement = $this->service->applyToVariant($variant->id, -2, StockMovement::TYPE_SALE_OUT, 'Penjualan');

        $this->assertSame(6, $variant->refresh()->stock);
        $this->assertSame(50, $product->refresh()->stock);
        $this->assertSame($product->id, $movement->product_id);
        $this->assertSame($variant->id, $movement->product_variant_id);
    }

    public function test_product_bucket_movement_is_rejected_for_products_with_variants(): void
    {
        $product = $this->makeProduct(['stock' => 50]);
        $this->makeVariant($product, ['stock' => 8]);

        try {
            $this->service->applyToProduct($product->id, 1, StockMovement::TYPE_MANUAL_IN, 'Restok');
            $this->fail('Pergerakan bucket utama produk ber-varian seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stock', $e->errors());
        }

        $this->assertSame(50, $product->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_negative_resulting_stock_and_zero_delta_are_rejected(): void
    {
        $product = $this->makeProduct(['stock' => 3]);

        try {
            $this->service->applyToProduct($product->id, -4, StockMovement::TYPE_MANUAL_OUT, 'Koreksi');
            $this->fail('Stok negatif seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stock', $e->errors());
        }

        try {
            $this->service->applyToProduct($product->id, 0, StockMovement::TYPE_MANUAL_IN, 'Tanpa perubahan');
            $this->fail('Delta nol seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('stock', $e->errors());
        }

        $this->assertSame(3, $product->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_missing_product_or_variant_is_rejected_explicitly(): void
    {
        foreach ([
            fn () => $this->service->applyToProduct(999999, 1, StockMovement::TYPE_MANUAL_IN, 'Restok'),
            fn () => $this->service->applyToVariant(999999, 1, StockMovement::TYPE_MANUAL_IN, 'Restok'),
        ] as $call) {
            try {
                $call();
                $this->fail('Bucket yang tidak ditemukan seharusnya ditolak.');
            } catch (ValidationException $e) {
                $this->assertArrayHasKey('stock', $e->errors());
            }
        }
    }

    public function test_failed_caller_transaction_rolls_back_stock_and_ledger(): void
    {
        $product = $this->makeProduct(['stock' => 10]);

        try {
            DB::transaction(function () use ($product) {
                $this->service->applyToProduct($product->id, -4, StockMovement::TYPE_SALE_OUT, 'Penjualan');
                throw new RuntimeException('Simulasi kegagalan setelah pencatatan.');
            });
            $this->fail('Transaksi seharusnya gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('Simulasi kegagalan setelah pencatatan.', $e->getMessage());
        }

        $this->assertSame(10, $product->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_ledger_snapshot_is_immutable_against_later_product_edits(): void
    {
        $product = $this->makeProduct(['name' => 'Nama Lama', 'sku' => 'SKU-LAMA', 'stock' => 10]);
        $actor = User::factory()->create();

        $movement = $this->service->applyToProduct(
            $product->id,
            5,
            StockMovement::TYPE_MANUAL_IN,
            'Restok awal',
            $actor,
            null,
        );

        $product->update(['name' => 'Nama Baru', 'sku' => 'SKU-BARU']);

        $movement->refresh();
        $this->assertSame('Nama Lama', $movement->product_name);
        $this->assertSame('SKU-LAMA', $movement->product_sku);
        $this->assertSame($actor->id, $movement->user_id);
        $this->assertSame($product->id, $movement->product->id);
        $this->assertNull($movement->variant);
        $this->assertNull($movement->order);
        $this->assertSame($actor->id, $movement->user->id);
    }

    public function test_ledger_is_readable_through_product_variant_and_order_relations(): void
    {
        $customer = User::factory()->create();
        $product = $this->makeProduct(['stock' => 20]);
        $variant = $this->makeVariant($product, ['stock' => 9]);

        $order = Order::create([
            'order_number' => 'MRS-STOCK-001',
            'user_id' => $customer->id,
            'recipient_name' => 'Budi',
            'recipient_phone' => '0812',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => 10000,
            'shipping_cost' => 0,
            'discount_amount' => 0,
            'total_amount' => 10000,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);

        $movement = $this->service->applyToVariant(
            $variant->id,
            -1,
            StockMovement::TYPE_SALE_OUT,
            'Penjualan',
            $customer,
            $order,
        );

        $this->assertTrue($product->stockMovements->contains('id', $movement->id));
        $this->assertTrue($variant->stockMovements->contains('id', $movement->id));
        $this->assertSame($order->id, $movement->order->id);
        $this->assertSame('MRS-STOCK-001', $movement->order_number);
        $this->assertSame('Keluar — Penjualan', $movement->type_label);
    }

    public function test_ledger_records_cannot_be_updated_or_deleted_via_model(): void
    {
        $product = $this->makeProduct(['stock' => 10]);
        $movement = $this->service->applyToProduct($product->id, 1, StockMovement::TYPE_MANUAL_IN, 'Restok');

        try {
            $movement->update(['reason' => 'Diubah']);
            $this->fail('Update ledger seharusnya ditolak.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('tidak dapat diubah', $e->getMessage());
        }

        try {
            $movement->delete();
            $this->fail('Delete ledger seharusnya ditolak.');
        } catch (LogicException $e) {
            $this->assertStringContainsString('tidak dapat dihapus', $e->getMessage());
        }

        $this->assertSame(1, StockMovement::count());
    }

    public function test_no_http_endpoints_exist_for_updating_or_deleting_ledger(): void
    {
        // Tahap 6.3 menambahkan halaman baca GET /admin/stock-movements dan
        // Tahap 6.4 menambahkan POST pembuatan penyesuaian manual; yang tetap
        // dilarang adalah endpoint pengubahan/penghapusan ledger yang ada.
        $stockRoutes = collect(Route::getRoutes())->filter(
            fn ($route) => str_contains($route->uri(), 'stock-movements'),
        );

        $mutatingRoutes = $stockRoutes->filter(
            fn ($route) => array_intersect($route->methods(), ['PUT', 'PATCH', 'DELETE']) !== [],
        );

        $this->assertCount(0, $mutatingRoutes);
    }
}
