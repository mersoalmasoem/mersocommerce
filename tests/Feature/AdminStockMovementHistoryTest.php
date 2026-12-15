<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class AdminStockMovementHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $customer;

    private User $actor;

    private Product $productA;

    private Product $productB;

    private ProductVariant $variantB;

    private Product $productC;

    private ProductVariant $variantC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['name' => 'Super Admin Riwayat']);
        $this->customer = $this->userWithRole(User::ROLE_CUSTOMER, ['name' => 'Pelanggan Riwayat']);
        $this->actor = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['name' => 'Admin Pelaku Stok']);

        $category = Category::create(['name' => 'Apparel', 'slug' => 'apparel', 'is_active' => true]);

        $this->productA = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Tanpa Varian',
            'slug' => 'produk-tanpa-varian',
            'sku' => 'MRS-UJI-A',
            'price' => 10000,
            'stock' => 100,
            'is_active' => true,
        ]);

        $this->productB = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Bervarian',
            'slug' => 'produk-bervarian',
            'sku' => 'MRS-UJI-B',
            'price' => 20000,
            'stock' => 0,
            'is_active' => true,
        ]);

        $this->variantB = ProductVariant::create([
            'product_id' => $this->productB->id,
            'size' => 'L',
            'color' => 'Navy',
            'sku' => 'MRS-UJI-B-L',
            'price' => null,
            'stock' => 50,
            'is_active' => true,
        ]);

        $this->productC = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk C',
            'slug' => 'produk-c',
            'sku' => 'MRS-UJI-C',
            'price' => 30000,
            'stock' => 0,
            'is_active' => true,
        ]);

        $this->variantC = ProductVariant::create([
            'product_id' => $this->productC->id,
            'size' => 'M',
            'color' => 'Putih',
            'sku' => 'MRS-UJI-C-M',
            'price' => null,
            'stock' => 20,
            'is_active' => true,
        ]);
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create($attributes);
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    private function makeMovement(array $overrides = []): StockMovement
    {
        $product = $overrides['product'] ?? $this->productA;
        $variant = $overrides['variant'] ?? null;
        unset($overrides['product'], $overrides['variant']);

        $movement = new StockMovement;
        $movement->forceFill(array_merge([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'product_variant_id' => $variant?->id,
            'variant_sku' => $variant?->sku,
            'variant_label' => $variant ? 'Ukuran '.$variant->size.' · Warna '.$variant->color : null,
            'type' => StockMovement::TYPE_SALE_OUT,
            'quantity_change' => -1,
            'stock_before' => 10,
            'stock_after' => 9,
            'reason' => 'Alasan uji',
            'order_id' => null,
            'order_number' => null,
            'user_id' => null,
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ], $overrides));
        $movement->save();

        return $movement;
    }

    public function test_super_admin_can_open_stock_movements_page(): void
    {
        $withActor = $this->makeMovement([
            'reason' => 'Penjualan oleh admin pelaku',
            'user_id' => $this->actor->id,
            'created_at' => Carbon::parse('2026-01-15 10:00:00'),
        ]);
        $this->makeMovement([
            'reason' => 'Saldo awal sistem',
            'type' => StockMovement::TYPE_OPENING_BALANCE,
            'quantity_change' => 100,
            'stock_before' => 0,
            'stock_after' => 100,
            'created_at' => Carbon::parse('2026-01-14 09:00:00'),
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index'))
            ->assertOk()
            ->assertSee('Riwayat Pergerakan Stok')
            ->assertSee('Riwayat Stok')
            ->assertSee('Admin Pelaku Stok')
            ->assertSee('Sistem')
            ->assertSee('Penjualan oleh admin pelaku');

        $movements = $response->viewData('movements');
        $this->assertSame(2, $movements->total());
        // Terbaru dahulu.
        $this->assertSame($withActor->id, $movements->first()->id);
        $this->assertSame(20, $movements->perPage());
    }

    public function test_customer_is_rejected_from_stock_movements_page(): void
    {
        $this->actingAs($this->customer)
            ->get(route('admin.stock-movements.index'))
            ->assertForbidden();
    }

    public function test_guest_is_redirected_to_admin_login_from_stock_movements_page(): void
    {
        $this->get(route('admin.stock-movements.index'))
            ->assertRedirect(route('admin.login'));
    }

    public function test_date_filter_works_and_reversed_range_is_normalized(): void
    {
        $this->makeMovement(['reason' => 'Penanda Awal Januari', 'created_at' => Carbon::parse('2026-01-05 10:00:00')]);
        $middle = $this->makeMovement(['reason' => 'Penanda Tengah Januari', 'created_at' => Carbon::parse('2026-01-15 10:00:00')]);
        $this->makeMovement(['reason' => 'Penanda Februari', 'created_at' => Carbon::parse('2026-02-01 10:00:00')]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['date_from' => '2026-01-10', 'date_to' => '2026-01-31']))
            ->assertOk()
            ->assertSee('Penanda Tengah Januari')
            ->assertDontSee('Penanda Awal Januari')
            ->assertDontSee('Penanda Februari');

        $this->assertSame([$middle->id], $response->viewData('movements')->getCollection()->modelKeys());

        $reversed = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['date_from' => '2026-01-31', 'date_to' => '2026-01-10']))
            ->assertOk()
            ->assertSee('Penanda Tengah Januari');

        $this->assertSame('2026-01-10', $reversed->viewData('dateFrom'));
        $this->assertSame('2026-01-31', $reversed->viewData('dateTo'));
    }

    public function test_product_variant_and_type_filters_work(): void
    {
        $productAMovement = $this->makeMovement(['reason' => 'Penanda Produk A']);
        $variantBMovement = $this->makeMovement([
            'product' => $this->productB,
            'variant' => $this->variantB,
            'type' => StockMovement::TYPE_RETURN_IN,
            'quantity_change' => 5,
            'stock_before' => 45,
            'stock_after' => 50,
            'reason' => 'Penanda Varian B',
        ]);
        $this->makeMovement([
            'product' => $this->productC,
            'variant' => $this->variantC,
            'type' => StockMovement::TYPE_RETURN_IN,
            'quantity_change' => 3,
            'reason' => 'Penanda Varian C',
        ]);

        $byProduct = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['product_id' => $this->productA->id]))
            ->assertOk()
            ->assertSee('Penanda Produk A')
            ->assertDontSee('Penanda Varian B');
        $this->assertSame([$productAMovement->id], $byProduct->viewData('movements')->getCollection()->modelKeys());

        $byVariant = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['variant_id' => $this->variantB->id]))
            ->assertOk()
            ->assertSee('Penanda Varian B')
            ->assertDontSee('Penanda Varian C');
        $this->assertSame([$variantBMovement->id], $byVariant->viewData('movements')->getCollection()->modelKeys());

        $byType = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['type' => StockMovement::TYPE_RETURN_IN]))
            ->assertOk()
            ->assertSee('Penanda Varian B')
            ->assertDontSee('Penanda Produk A');
        $this->assertSame(2, $byType->viewData('movements')->total());

        // Dropdown varian filter mengikuti produk terpilih. (Form penyesuaian
        // manual di halaman yang sama sengaja memuat semua varian, maka
        // pemeriksaan dilakukan pada data dropdown filter, bukan teks halaman.)
        $scoped = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['product_id' => $this->productB->id]))
            ->assertOk()
            ->assertSee('MRS-UJI-B-L');

        $this->assertSame([$this->variantB->id], $scoped->viewData('variants')->modelKeys());
    }

    public function test_search_matches_product_name_sku_variant_sku_order_number_and_reason(): void
    {
        $byOrder = $this->makeMovement(['order_number' => 'MRS-ORDER-CARI', 'reason' => 'Alasan pesanan cari']);
        $byReason = $this->makeMovement(['reason' => 'Alasan unik pencarianXYZ']);
        $byVariantSku = $this->makeMovement([
            'product' => $this->productB,
            'variant' => $this->variantB,
            'type' => StockMovement::TYPE_MANUAL_IN,
            'quantity_change' => 4,
            'reason' => 'Alasan varian cari',
        ]);
        $byProductName = $this->makeMovement(['product_name' => 'Produk Snapshot CariNama', 'reason' => 'Alasan nama cari']);
        $byProductSku = $this->makeMovement(['product_sku' => 'SKU-CARI-02', 'reason' => 'Alasan sku cari']);

        $cases = [
            'Produk Snapshot CariNama' => $byProductName,
            'SKU-CARI-02' => $byProductSku,
            'MRS-UJI-B-L' => $byVariantSku,
            'MRS-ORDER-CARI' => $byOrder,
            'pencarianXYZ' => $byReason,
        ];

        foreach ($cases as $query => $expected) {
            $response = $this->actingAs($this->superAdmin)
                ->get(route('admin.stock-movements.index', ['q' => $query]))
                ->assertOk();

            $this->assertSame([$expected->id], $response->viewData('movements')->getCollection()->modelKeys(), "Pencarian {$query} harus menemukan tepat satu catatan.");
        }
    }

    public function test_combined_filters_work(): void
    {
        $target = $this->makeMovement([
            'type' => StockMovement::TYPE_SALE_OUT,
            'quantity_change' => -2,
            'reason' => 'Gabungan cocok penjualan',
            'created_at' => Carbon::parse('2026-01-20 12:00:00'),
        ]);
        $this->makeMovement([
            'type' => StockMovement::TYPE_RETURN_IN,
            'quantity_change' => 2,
            'reason' => 'Gabungan cocok pengembalian',
            'created_at' => Carbon::parse('2026-01-20 12:00:00'),
        ]);
        $this->makeMovement([
            'product' => $this->productB,
            'variant' => $this->variantB,
            'type' => StockMovement::TYPE_SALE_OUT,
            'quantity_change' => -1,
            'reason' => 'Gabungan cocok penjualan',
            'created_at' => Carbon::parse('2026-01-20 12:00:00'),
        ]);
        $this->makeMovement([
            'type' => StockMovement::TYPE_SALE_OUT,
            'quantity_change' => -1,
            'reason' => 'Gabungan cocok penjualan',
            'created_at' => Carbon::parse('2026-02-20 12:00:00'),
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', [
                'q' => 'Gabungan cocok',
                'date_from' => '2026-01-01',
                'date_to' => '2026-01-31',
                'product_id' => $this->productA->id,
                'type' => StockMovement::TYPE_SALE_OUT,
            ]))
            ->assertOk()
            ->assertSee('Gabungan cocok penjualan')
            ->assertDontSee('Gabungan cocok pengembalian');

        $this->assertSame([$target->id], $response->viewData('movements')->getCollection()->modelKeys());
    }

    public function test_summary_uses_signed_quantities_and_separates_opening_balance(): void
    {
        $this->makeMovement(['type' => StockMovement::TYPE_OPENING_BALANCE, 'quantity_change' => 100, 'stock_before' => 0, 'stock_after' => 100]);
        $this->makeMovement([
            'product' => $this->productB,
            'variant' => $this->variantB,
            'type' => StockMovement::TYPE_OPENING_BALANCE,
            'quantity_change' => 50,
            'stock_before' => 0,
            'stock_after' => 50,
        ]);
        $this->makeMovement(['type' => StockMovement::TYPE_SALE_OUT, 'quantity_change' => -30]);
        $this->makeMovement(['type' => StockMovement::TYPE_RETURN_IN, 'quantity_change' => 10]);
        $this->makeMovement(['type' => StockMovement::TYPE_MANUAL_IN, 'quantity_change' => 7]);
        $this->makeMovement(['type' => StockMovement::TYPE_MANUAL_OUT, 'quantity_change' => -3]);
        $this->makeMovement(['type' => StockMovement::TYPE_ADJUSTMENT, 'quantity_change' => -2]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index'))
            ->assertOk()
            ->assertViewHas('summary', [
                'totalRecords' => 7,
                'totalIn' => 17,
                'totalOut' => 35,
                'totalReturn' => 10,
                'netAdjustment' => 2,
                'openingBalance' => 150,
            ]);

        // Memfilter hanya opening balance: arus periode berjalan nol, saldo awal terpisah.
        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['type' => StockMovement::TYPE_OPENING_BALANCE]))
            ->assertOk()
            ->assertViewHas('summary', [
                'totalRecords' => 2,
                'totalIn' => 0,
                'totalOut' => 0,
                'totalReturn' => 0,
                'netAdjustment' => 0,
                'openingBalance' => 150,
            ]);

        // Ringkasan mengikuti filter jenis.
        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['type' => StockMovement::TYPE_SALE_OUT]))
            ->assertOk()
            ->assertViewHas('summary.totalIn', 0)
            ->assertViewHas('summary.totalOut', 30)
            ->assertViewHas('summary.openingBalance', 0);
    }

    public function test_snapshot_is_shown_even_after_master_product_changes(): void
    {
        $movement = $this->makeMovement([
            'product_name' => 'Nama Snapshot Lama',
            'product_sku' => 'SKU-SNAPSHOT-LAMA',
            'reason' => 'Penanda snapshot',
        ]);

        $this->productA->update([
            'name' => 'Nama Master Baru',
            'sku' => 'SKU-MASTER-BARU',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index'))
            ->assertOk()
            ->assertSee('Nama Snapshot Lama')
            ->assertSee('SKU-SNAPSHOT-LAMA');

        $first = $response->viewData('movements')->first();
        $this->assertSame($movement->id, $first->id);
        $this->assertSame('Nama Snapshot Lama', $first->product_name);
        $this->assertSame('SKU-SNAPSHOT-LAMA', $first->product_sku);
    }

    public function test_pagination_preserves_filter_query_string(): void
    {
        for ($i = 1; $i <= 25; $i++) {
            $this->makeMovement([
                'reason' => 'Penanda pagination '.$i,
                'created_at' => Carbon::parse('2026-01-01 00:00:00')->addMinutes($i),
            ]);
        }
        $this->makeMovement([
            'reason' => 'Catatan di luar filter pagination',
            'created_at' => Carbon::parse('2026-02-01 00:00:00'),
        ]);

        $pageOne = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['q' => 'Penanda pagination']))
            ->assertOk();

        $movements = $pageOne->viewData('movements');
        $this->assertSame(25, $movements->total());
        $this->assertSame(20, $movements->perPage());
        $this->assertCount(20, $movements);
        // Urutan terbaru dahulu pada halaman pertama.
        $pageOne->assertSee('Penanda pagination 25');
        $pageOne->assertDontSee('Catatan di luar filter pagination');
        $this->assertStringContainsString('q=Penanda%20pagination', (string) $movements->nextPageUrl());
        $this->assertStringContainsString('page=2', (string) $movements->nextPageUrl());

        $pageTwo = $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['q' => 'Penanda pagination', 'page' => 2]))
            ->assertOk()
            ->assertSee('Penanda pagination 1');

        $this->assertCount(5, $pageTwo->viewData('movements'));
    }

    public function test_empty_state_is_shown_when_no_movements_match(): void
    {
        $this->makeMovement(['reason' => 'Ada catatan lain']);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['q' => 'tidak-ada-penanda-xyz']))
            ->assertOk()
            ->assertSee('Tidak ada riwayat pergerakan stok yang cocok dengan filter saat ini')
            ->assertViewHas('summary.totalRecords', 0)
            ->assertViewHas('summary.totalIn', 0)
            ->assertViewHas('summary.openingBalance', 0);
    }

    public function test_invalid_filter_values_are_rejected(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['date_from' => 'bukan-tanggal']))
            ->assertSessionHasErrors('date_from');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['type' => 'jenis-ngasal']))
            ->assertSessionHasErrors('type');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index', ['product_id' => 999999]))
            ->assertSessionHasErrors('product_id');
    }

    public function test_no_update_or_delete_routes_exist_for_stock_movements(): void
    {
        $mutatingRoutes = collect(Route::getRoutes())
            ->filter(fn ($route) => str_starts_with($route->uri(), 'admin/stock-movements'))
            ->filter(fn ($route) => array_intersect($route->methods(), ['PUT', 'PATCH', 'DELETE']) !== [])
            ->all();

        $this->assertSame([], $mutatingRoutes);

        $this->actingAs($this->superAdmin)
            ->put(url('/admin/stock-movements/1'))
            ->assertNotFound();

        $this->actingAs($this->superAdmin)
            ->delete(url('/admin/stock-movements/1'))
            ->assertNotFound();
    }
}
