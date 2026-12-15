<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use App\Services\StockMovementService;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use RuntimeException;
use Tests\TestCase;

class ProductStockSeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
    }

    private function seedProductsAndVariants(): void
    {
        (new ProductSeeder)->run();
        (new ProductVariantSeeder)->run();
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

    public function test_first_seed_run_creates_products_variants_and_opening_balances_per_bucket_rules(): void
    {
        $this->seedProductsAndVariants();

        // Produk tanpa varian: stok utama terisi lewat opening_balance.
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->assertSame(35, $mug->stock);

        $mugMovement = StockMovement::where('product_id', $mug->id)
            ->whereNull('product_variant_id')->firstOrFail();
        $this->assertSame(StockMovement::TYPE_OPENING_BALANCE, $mugMovement->type);
        $this->assertSame(35, $mugMovement->quantity_change);
        $this->assertSame(0, $mugMovement->stock_before);
        $this->assertSame(35, $mugMovement->stock_after);
        $this->assertSame('Mug Keramik Bandung', $mugMovement->product_name);
        $this->assertSame('MRS-TUM-002', $mugMovement->product_sku);

        // Produk ber-varian: stok utama tetap 0 dan tanpa opening balance bucket utama.
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $this->assertSame(0, $kaos->stock);
        $this->assertSame(0, StockMovement::where('product_id', $kaos->id)->whereNull('product_variant_id')->count());

        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();
        $this->assertSame(6, $xl->stock);
        $xlMovement = StockMovement::where('product_variant_id', $xl->id)->firstOrFail();
        $this->assertSame(StockMovement::TYPE_OPENING_BALANCE, $xlMovement->type);
        $this->assertSame(6, $xlMovement->quantity_change);
        $this->assertSame(6, $xlMovement->stock_after);

        // Varian dan produk stok nol tidak mendapatkan catatan.
        $hoodieXl = ProductVariant::where('sku', 'MRS-APR-002-XL-NVY')->firstOrFail();
        $this->assertSame(0, $hoodieXl->stock);
        $this->assertSame(0, StockMovement::where('product_variant_id', $hoodieXl->id)->count());

        $pouch = Product::where('slug', 'pouch-serbaguna-merso')->firstOrFail();
        $this->assertSame(0, $pouch->stock);
        $this->assertSame(0, StockMovement::where('product_id', $pouch->id)->count());

        // Rekonsiliasi: jumlah ledger sama dengan bucket operasional.
        $ledgerSum = (int) StockMovement::sum('quantity_change');
        $bucketSum = (int) Product::whereDoesntHave('variants')->sum('stock') + (int) ProductVariant::sum('stock');
        $this->assertSame($bucketSum, $ledgerSum);
    }

    public function test_rerunning_seeders_does_not_overwrite_running_stock_or_duplicate_openings(): void
    {
        $this->seedProductsAndVariants();

        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();

        // Simulasi perubahan stok berjalan sesudah seed pertama (melalui service, seperti aplikasi).
        $service = app(StockMovementService::class);
        $service->applyToProduct($mug->id, -5, StockMovement::TYPE_SALE_OUT, 'Penjualan uji seeder ulang');
        $service->applyToVariant($xl->id, -2, StockMovement::TYPE_ADJUSTMENT, 'Koreksi uji seeder ulang');
        $mug->refresh();
        $xl->refresh();
        $this->assertSame(30, $mug->stock);
        $this->assertSame(4, $xl->stock);

        $movementsBefore = StockMovement::count();
        $openingBefore = StockMovement::where('type', StockMovement::TYPE_OPENING_BALANCE)->count();

        // Nama katalog yang diubah manual dikembalikan seeder, stok tidak.
        // Gambar, harga coret, dan relasi galeri juga tidak boleh disentuh seeder.
        $mug->update([
            'name' => 'Nama Diubah Manual',
            'image' => 'products/mug-manual.jpg',
            'compare_at_price' => 99999,
        ]);
        ProductImage::create([
            'product_id' => $mug->id,
            'image_path' => 'products/mug-gallery.jpg',
            'alt_text' => 'Galeri mug',
            'sort_order' => 0,
        ]);

        // Katalog varian yang diubah manual dikembalikan seeder, stoknya tidak.
        $xl->update(['size' => 'XXL', 'price' => 1]);

        $this->seedProductsAndVariants();

        $mug->refresh();
        $xl->refresh();

        $this->assertSame(30, $mug->stock);
        $this->assertSame(4, $xl->stock);
        $this->assertSame('Mug Keramik Bandung', $mug->name);
        $this->assertSame('products/mug-manual.jpg', $mug->image);
        $this->assertSame(99999, $mug->compare_at_price);
        $this->assertTrue($mug->images()->where('image_path', 'products/mug-gallery.jpg')->exists());
        $this->assertSame('XL', $xl->size);
        $this->assertSame(99000, $xl->price);
        $this->assertSame($movementsBefore, StockMovement::count());
        $this->assertSame($openingBefore, StockMovement::where('type', StockMovement::TYPE_OPENING_BALANCE)->count());

        // Histori penjualan/koreksi tetap ada dan tidak berubah.
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $mug->id,
            'type' => StockMovement::TYPE_SALE_OUT,
            'quantity_change' => -5,
        ]);
    }

    public function test_product_seeder_failure_rolls_back_new_products_atomically(): void
    {
        $this->bindFailingStockService();

        try {
            (new ProductSeeder)->run();
            $this->fail('Seeder seharusnya gagal saat pencatatan ledger dipaksakan gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('Kegagalan ledger yang dipaksakan.', $e->getMessage());
        }

        $this->assertSame(0, Product::count());
        $this->assertSame(0, StockMovement::count());
    }

    public function test_variant_seeder_failure_rolls_back_new_variants_atomically(): void
    {
        (new ProductSeeder)->run();
        $productMovementsBefore = StockMovement::count();

        $this->bindFailingStockService();

        try {
            (new ProductVariantSeeder)->run();
            $this->fail('Seeder varian seharusnya gagal saat pencatatan ledger dipaksakan gagal.');
        } catch (RuntimeException $e) {
            $this->assertSame('Kegagalan ledger yang dipaksakan.', $e->getMessage());
        }

        $this->assertSame(0, ProductVariant::count());
        $this->assertSame($productMovementsBefore, StockMovement::count());
        $this->assertSame(0, StockMovement::whereNotNull('product_variant_id')->count());
    }

    public function test_rerunning_seeders_gives_opening_balance_only_to_newly_created_rows(): void
    {
        $this->seedProductsAndVariants();

        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $pulpen = Product::where('slug', 'pulpen-gel-merso')->firstOrFail();
        $xl = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();

        // Stok berjalan baris lama berubah melalui service seperti aplikasi.
        app(StockMovementService::class)
            ->applyToProduct($mug->id, -5, StockMovement::TYPE_SALE_OUT, 'Penjualan uji baris baru');

        // Simulasi baris yang belum ada pada run berikutnya: satu produk tanpa
        // varian dan satu varian dihapus pada level tabel (basis data uji segar,
        // tanpa pesanan), termasuk catatan ledger miliknya.
        DB::table('stock_movements')->where('product_variant_id', $xl->id)->delete();
        DB::table('product_variants')->where('id', $xl->id)->delete();
        DB::table('stock_movements')->where('product_id', $pulpen->id)->delete();
        DB::table('products')->where('id', $pulpen->id)->delete();

        $movementsBefore = StockMovement::count();
        $openingBefore = StockMovement::where('type', StockMovement::TYPE_OPENING_BALANCE)->count();

        $this->seedProductsAndVariants();

        // Baris yang baru dibuat kembali mendapat tepat satu opening_balance dari stok 0.
        $pulpenBaru = Product::where('sku', 'MRS-STA-003')->firstOrFail();
        $this->assertSame(200, $pulpenBaru->stock);
        $pulpenMovements = StockMovement::where('product_id', $pulpenBaru->id)
            ->whereNull('product_variant_id')->get();
        $this->assertCount(1, $pulpenMovements);
        $this->assertSame(StockMovement::TYPE_OPENING_BALANCE, $pulpenMovements->first()->type);
        $this->assertSame(200, $pulpenMovements->first()->quantity_change);
        $this->assertSame(0, $pulpenMovements->first()->stock_before);
        $this->assertSame(200, $pulpenMovements->first()->stock_after);

        $xlBaru = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();
        $this->assertSame(6, $xlBaru->stock);
        $xlMovements = StockMovement::where('product_variant_id', $xlBaru->id)->get();
        $this->assertCount(1, $xlMovements);
        $this->assertSame(StockMovement::TYPE_OPENING_BALANCE, $xlMovements->first()->type);
        $this->assertSame(6, $xlMovements->first()->quantity_change);

        // Baris lama tidak disentuh: stok berjalan tetap, tanpa opening tambahan.
        $mug->refresh();
        $this->assertSame(30, $mug->stock);
        $this->assertSame(1, StockMovement::where('product_id', $mug->id)
            ->where('type', StockMovement::TYPE_OPENING_BALANCE)->count());
        $this->assertSame($movementsBefore + 2, StockMovement::count());
        $this->assertSame($openingBefore + 2, StockMovement::where('type', StockMovement::TYPE_OPENING_BALANCE)->count());

        // Rekonsiliasi kembali utuh sesudah run kedua.
        $ledgerSum = (int) StockMovement::sum('quantity_change');
        $bucketSum = (int) Product::whereDoesntHave('variants')->sum('stock') + (int) ProductVariant::sum('stock');
        $this->assertSame($bucketSum, $ledgerSum);
    }
}
