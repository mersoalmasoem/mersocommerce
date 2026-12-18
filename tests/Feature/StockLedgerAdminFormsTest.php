<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockMovementService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class StockLedgerAdminFormsTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(ProductVariantSeeder::class);

        $this->superAdmin = User::factory()->create();
        $this->superAdmin->forceFill(['role' => User::ROLE_SUPER_ADMIN])->save();

        $this->category = Category::where('slug', 'apparel')->firstOrFail();
    }

    /** @param array<string, mixed> $overrides */
    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Produk Ledger Uji',
            'sku' => 'MRS-LEDGER-001',
            'category_id' => $this->category->id,
            'slug' => '',
            'description' => 'Produk uji ledger stok.',
            'price' => 50000,
            'compare_at_price' => null,
            'stock' => 17,
            'is_active' => '1',
        ], $overrides);
    }

    private function bindFailingStockService(): void
    {
        $this->app->instance(StockMovementService::class, new class extends StockMovementService
        {
            public function applyToProduct(int $productId, int $delta, string $type, ?string $reason = null, ?User $actor = null, ?Order $order = null): StockMovement
            {
                throw new RuntimeException('Kegagalan ledger yang dipaksakan.');
            }

            public function applyToVariant(int $variantId, int $delta, string $type, ?string $reason = null, ?User $actor = null, ?Order $order = null): StockMovement
            {
                throw new RuntimeException('Kegagalan ledger yang dipaksakan.');
            }
        });
    }

    public function test_creating_product_with_initial_stock_records_opening_balance(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload())
            ->assertRedirect();

        $product = Product::where('sku', 'MRS-LEDGER-001')->firstOrFail();
        $this->assertSame(17, $product->stock);

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(StockMovement::TYPE_OPENING_BALANCE, $movement->type);
        $this->assertSame(17, $movement->quantity_change);
        $this->assertSame(0, $movement->stock_before);
        $this->assertSame(17, $movement->stock_after);
        $this->assertSame($this->superAdmin->id, $movement->user_id);
        $this->assertNull($movement->product_variant_id);
    }

    public function test_creating_product_with_zero_stock_records_no_movement(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload(['stock' => 0]))
            ->assertRedirect();

        $created = Product::where('sku', 'MRS-LEDGER-001')->firstOrFail();
        $this->assertSame(0, StockMovement::where('product_id', $created->id)->count());
        $this->assertSame(0, $created->stock);
    }

    public function test_creating_variant_with_initial_stock_records_opening_balance_on_variant_bucket(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $mainStockBefore = $mug->stock;

        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants', [
                'size' => 'Besar',
                'color' => null,
                'sku' => 'MRS-TUM-002-BSR',
                'price' => null,
                'stock' => 9,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.variants.index', $mug->slug));

        $variant = ProductVariant::where('sku', 'MRS-TUM-002-BSR')->firstOrFail();
        $this->assertSame(9, $variant->stock);
        $this->assertSame($mainStockBefore, $mug->refresh()->stock);

        $movement = StockMovement::where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame(StockMovement::TYPE_OPENING_BALANCE, $movement->type);
        $this->assertSame(9, $movement->quantity_change);
        $this->assertSame(0, $movement->stock_before);
        $this->assertSame(9, $movement->stock_after);
        $this->assertSame($this->superAdmin->id, $movement->user_id);
    }

    public function test_updating_product_stock_records_signed_delta_against_locked_current_stock(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Delta Uji',
            'slug' => 'produk-delta-uji',
            'sku' => 'MRS-DELTA-001',
            'price' => 10000,
            'stock' => 10,
            'is_active' => true,
        ]);

        // Stok aktual berubah setelah form "dimuat" (mis. checkout berjalan bersamaan):
        // delta harus dihitung dari nilai database terkini (7), bukan nilai form lama (10).
        $product->update(['stock' => 7]);

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => 'Produk Delta Uji',
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 10000,
                'stock' => 12,
                'stock_reason' => 'Restok gudang',
            ]))
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(StockMovement::TYPE_ADJUSTMENT, $movement->type);
        $this->assertSame(7, $movement->stock_before);
        $this->assertSame(5, $movement->quantity_change);
        $this->assertSame(12, $movement->stock_after);
        $this->assertSame('Restok gudang', $movement->reason);
        $this->assertSame(12, $product->refresh()->stock);
    }

    public function test_updating_variant_stock_records_signed_delta(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $variant = ProductVariant::create([
            'product_id' => $mug->id,
            'size' => 'Kecil',
            'color' => null,
            'sku' => 'MRS-TUM-002-KCL',
            'stock' => 9,
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$mug->slug.'/variants/'.$variant->id, [
                'size' => 'Kecil',
                'color' => null,
                'sku' => 'MRS-TUM-002-KCL',
                'price' => null,
                'stock' => 4,
                'stock_reason' => 'Koreksi stok hilang',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.variants.index', $mug->slug));

        $movement = StockMovement::where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame(StockMovement::TYPE_ADJUSTMENT, $movement->type);
        $this->assertSame(9, $movement->stock_before);
        $this->assertSame(-5, $movement->quantity_change);
        $this->assertSame(4, $movement->stock_after);
        $this->assertSame(4, $variant->refresh()->stock);
    }

    public function test_stock_change_without_reason_succeeds_and_unchanged_stock_does_not_create_movement(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Alasan Uji',
            'slug' => 'produk-alasan-uji',
            'sku' => 'MRS-REASON-001',
            'price' => 10000,
            'stock' => 10,
            'is_active' => true,
        ]);

        // Berubah tanpa alasan: tetap berhasil dan tercatat di ledger.
        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => 'Nama Berubah Tanpa Alasan',
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 10000,
                'stock' => 20,
            ]))
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $product->refresh();
        $this->assertSame('Nama Berubah Tanpa Alasan', $product->name);
        $this->assertSame(20, $product->stock);

        $movement = StockMovement::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(10, $movement->quantity_change);
        $this->assertNull($movement->reason);

        // Tidak berubah stok: tidak ada movement baru.
        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => 'Nama Harga Berubah',
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 11000,
                'stock' => 20,
            ]))
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $this->assertSame('Nama Harga Berubah', $product->refresh()->name);
        $this->assertSame(11000, $product->price);
        $this->assertSame(1, StockMovement::where('product_id', $product->id)->count());
    }

    public function test_variant_stock_change_without_reason_succeeds(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $variant = ProductVariant::create([
            'product_id' => $mug->id,
            'size' => 'Sedang',
            'color' => null,
            'sku' => 'MRS-TUM-002-SDG',
            'stock' => 6,
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$mug->slug.'/variants/'.$variant->id, [
                'size' => 'Sedang',
                'color' => null,
                'sku' => 'MRS-TUM-002-SDG',
                'price' => null,
                'stock' => 8,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.variants.index', $mug->slug));

        $this->assertSame(8, $variant->refresh()->stock);

        $movement = StockMovement::where('product_variant_id', $variant->id)->firstOrFail();
        $this->assertSame(2, $movement->quantity_change);
        $this->assertNull($movement->reason);
    }

    public function test_reason_inputs_are_removed_from_admin_stock_forms(): void
    {
        $product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->get('/admin/products/'.$product->slug.'/edit')
            ->assertOk()
            ->assertDontSee('name="stock_reason"', false);

        $this->actingAs($this->superAdmin)
            ->get('/admin/products/'.$product->slug.'/variants')
            ->assertOk()
            ->assertDontSee('name="stock_reason"', false);

        $this->actingAs($this->superAdmin)
            ->get('/admin/stock-movements')
            ->assertOk()
            ->assertDontSee('name="reason"', false);
    }

    public function test_product_with_variants_main_stock_is_not_changed_through_product_form(): void
    {
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $mainStockBefore = $kaos->stock;

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$kaos->slug, $this->productPayload([
                'name' => $kaos->name,
                'sku' => $kaos->sku,
                'slug' => $kaos->slug,
                'price' => $kaos->price,
                'stock' => 999,
                'stock_reason' => 'Percobaan mengubah stok utama',
            ]))
            ->assertRedirect(route('admin.products.edit', $kaos->slug));

        $this->assertSame($mainStockBefore, $kaos->refresh()->stock);
        $this->assertSame(0, StockMovement::where('product_id', $kaos->id)->whereNull('product_variant_id')->count());
    }

    public function test_ledger_failure_rolls_back_product_creation(): void
    {
        $this->bindFailingStockService();

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload())
            ->assertStatus(500);

        $this->assertDatabaseMissing('products', ['sku' => 'MRS-LEDGER-001']);
        $this->assertSame(0, StockMovement::where('product_sku', 'MRS-LEDGER-001')->count());
    }

    public function test_ledger_failure_rolls_back_product_update_and_stock(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Rollback Uji',
            'slug' => 'produk-rollback-uji',
            'sku' => 'MRS-ROLLBACK-001',
            'price' => 10000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->bindFailingStockService();

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => 'Nama Seharusnya Rollback',
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 10000,
                'stock' => 20,
                'stock_reason' => 'Restok yang ledger-nya gagal',
            ]))
            ->assertStatus(500);

        $product->refresh();
        $this->assertSame('Produk Rollback Uji', $product->name);
        $this->assertSame(10, $product->stock);
        $this->assertSame(0, StockMovement::where('product_id', $product->id)->count());
    }
}
