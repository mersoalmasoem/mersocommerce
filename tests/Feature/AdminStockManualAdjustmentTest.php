<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class AdminStockManualAdjustmentTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    private User $customer;

    private Product $productA;

    private Product $productB;

    private ProductVariant $variantB;

    private ProductVariant $variantC;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN, ['name' => 'Super Admin Stok']);
        $this->customer = $this->userWithRole(User::ROLE_CUSTOMER, ['name' => 'Pelanggan Stok']);

        $category = Category::create(['name' => 'Apparel', 'slug' => 'apparel', 'is_active' => true]);

        $this->productA = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Tanpa Varian',
            'slug' => 'produk-tanpa-varian',
            'sku' => 'MRS-ADJ-A',
            'price' => 10000,
            'stock' => 10,
            'is_active' => true,
        ]);

        $this->productB = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Bervarian',
            'slug' => 'produk-bervarian',
            'sku' => 'MRS-ADJ-B',
            'price' => 20000,
            // Stok utama produk bervarian sengaja menyimpang untuk membuktikan tidak disentuh.
            'stock' => 7,
            'is_active' => true,
        ]);

        $this->variantB = ProductVariant::create([
            'product_id' => $this->productB->id,
            'size' => 'L',
            'color' => 'Navy',
            'sku' => 'MRS-ADJ-B-L',
            'price' => null,
            'stock' => 5,
            'is_active' => true,
        ]);

        $productC = Product::create([
            'category_id' => $category->id,
            'name' => 'Produk C',
            'slug' => 'produk-c',
            'sku' => 'MRS-ADJ-C',
            'price' => 30000,
            'stock' => 0,
            'is_active' => true,
        ]);

        $this->variantC = ProductVariant::create([
            'product_id' => $productC->id,
            'size' => 'M',
            'color' => 'Putih',
            'sku' => 'MRS-ADJ-C-M',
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

    /** @param array<string, mixed> $overrides */
    private function adjustmentPayload(array $overrides = []): array
    {
        return array_merge([
            'type' => StockMovement::TYPE_MANUAL_IN,
            'product_id' => $this->productA->id,
            'variant_id' => null,
            'quantity' => 5,
            'target_stock' => null,
            'reason' => 'Penyesuaian manual uji',
        ], $overrides);
    }

    private function postAdjustment(array $overrides = [])
    {
        return $this->actingAs($this->superAdmin)
            ->post(route('admin.stock-movements.store'), $this->adjustmentPayload($overrides));
    }

    public function test_super_admin_sees_manual_adjustment_form_on_history_page(): void
    {
        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index'))
            ->assertOk()
            ->assertSee('Penyesuaian Stok Manual')
            ->assertSee('Saldo Fisik Aktual')
            ->assertSee('Simpan Penyesuaian')
            ->assertSee('Stok saat ini: pilih produk terlebih dahulu');
    }

    public function test_customer_and_guest_cannot_submit_manual_adjustment(): void
    {
        $this->actingAs($this->customer)
            ->post(route('admin.stock-movements.store'), $this->adjustmentPayload())
            ->assertForbidden();

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_guest_is_redirected_to_admin_login_when_submitting_manual_adjustment(): void
    {
        $this->post(route('admin.stock-movements.store'), $this->adjustmentPayload())
            ->assertRedirect(route('admin.login'));

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_manual_in_increases_product_stock_and_records_ledger_snapshot(): void
    {
        $this->postAdjustment([
            'quantity' => 5,
            'reason' => 'Stok masuk dari gudang',
        ])
            ->assertRedirect(route('admin.stock-movements.index'))
            ->assertSessionHas('success');

        $this->assertSame(15, $this->productA->refresh()->stock);

        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->productA->id,
            'product_name' => 'Produk Tanpa Varian',
            'product_sku' => 'MRS-ADJ-A',
            'product_variant_id' => null,
            'variant_sku' => null,
            'type' => StockMovement::TYPE_MANUAL_IN,
            'quantity_change' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
            'reason' => 'Stok masuk dari gudang',
            'user_id' => $this->superAdmin->id,
            'order_number' => null,
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index'))
            ->assertOk()
            ->assertSee('Stok masuk dari gudang')
            ->assertSee('Masuk — Penyesuaian Manual')
            ->assertSee('Super Admin Stok');
    }

    public function test_manual_out_decreases_product_stock_and_records_signed_ledger_entry(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_MANUAL_OUT,
            'quantity' => 4,
            'reason' => 'Stok keluar karena rusak',
        ])->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(6, $this->productA->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->productA->id,
            'product_variant_id' => null,
            'type' => StockMovement::TYPE_MANUAL_OUT,
            'quantity_change' => -4,
            'stock_before' => 10,
            'stock_after' => 6,
            'reason' => 'Stok keluar karena rusak',
            'user_id' => $this->superAdmin->id,
        ]);
    }

    public function test_adjustment_to_higher_physical_stock_records_positive_delta(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => null,
            'target_stock' => 15,
            'reason' => 'Opname menemukan stok lebih',
        ])->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(15, $this->productA->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity_change' => 5,
            'stock_before' => 10,
            'stock_after' => 15,
            'reason' => 'Opname menemukan stok lebih',
        ]);
    }

    public function test_adjustment_to_lower_physical_stock_records_negative_delta(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => null,
            'target_stock' => 6,
            'reason' => 'Opname menemukan stok kurang',
        ])->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(6, $this->productA->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity_change' => -4,
            'stock_before' => 10,
            'stock_after' => 6,
            'reason' => 'Opname menemukan stok kurang',
        ]);
    }

    public function test_adjustment_to_same_stock_is_rejected_without_ledger_entry(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => null,
            'target_stock' => 10,
            'reason' => 'Opname tidak berubah',
        ])->assertSessionHasErrors('target_stock');

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_manual_out_that_would_make_stock_negative_is_rejected(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_MANUAL_OUT,
            'quantity' => 11,
            'reason' => 'Keluar melebihi stok',
        ])->assertSessionHasErrors('stock');

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_reason_is_optional_and_limited_to_500_characters(): void
    {
        // Alasan kosong tidak lagi menghalangi penyesuaian stok.
        $this->postAdjustment(['reason' => ''])
            ->assertRedirect(route('admin.stock-movements.index'))
            ->assertSessionHas('success');

        $this->assertSame(15, $this->productA->refresh()->stock);
        $this->assertNull(StockMovement::firstOrFail()->reason);

        // Bila diisi, alasan tetap dibatasi maksimal 500 karakter.
        $this->postAdjustment(['reason' => str_repeat('a', 501)])
            ->assertSessionHasErrors('reason');

        $this->assertSame(15, $this->productA->refresh()->stock);
        $this->assertSame(1, StockMovement::count());

        // Tepat 500 karakter diterima.
        $reason = str_repeat('b', 500);
        $this->postAdjustment(['reason' => $reason])
            ->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(20, $this->productA->refresh()->stock);
        $this->assertSame($reason, StockMovement::orderByDesc('id')->firstOrFail()->reason);
    }

    public function test_quantity_and_target_stock_validation(): void
    {
        $this->postAdjustment(['quantity' => 0])
            ->assertSessionHasErrors('quantity');

        $this->postAdjustment(['quantity' => 'abc'])
            ->assertSessionHasErrors('quantity');

        $this->postAdjustment([
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => null,
            'target_stock' => -1,
        ])->assertSessionHasErrors('target_stock');

        $this->postAdjustment([
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity' => null,
            'target_stock' => null,
        ])->assertSessionHasErrors('target_stock');

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_only_manual_action_types_are_accepted(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_SALE_OUT,
            'quantity' => 1,
        ])->assertSessionHasErrors('type');

        $this->postAdjustment([
            'type' => StockMovement::TYPE_OPENING_BALANCE,
            'quantity' => 1,
        ])->assertSessionHasErrors('type');

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_variant_product_requires_a_valid_variant_and_never_touches_main_stock(): void
    {
        $reason500 = str_repeat('v', 500);

        $this->postAdjustment([
            'product_id' => $this->productB->id,
            'variant_id' => $this->variantB->id,
            'quantity' => 3,
            'reason' => $reason500,
        ])->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(8, $this->variantB->refresh()->stock);
        $this->assertSame(7, $this->productB->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_id' => $this->productB->id,
            'product_name' => 'Produk Bervarian',
            'product_sku' => 'MRS-ADJ-B',
            'product_variant_id' => $this->variantB->id,
            'variant_sku' => 'MRS-ADJ-B-L',
            'variant_label' => 'Ukuran L · Warna Navy',
            'type' => StockMovement::TYPE_MANUAL_IN,
            'quantity_change' => 3,
            'stock_before' => 5,
            'stock_after' => 8,
            'reason' => $reason500,
            'user_id' => $this->superAdmin->id,
        ]);
    }

    public function test_variant_product_without_variant_is_rejected(): void
    {
        $this->postAdjustment([
            'product_id' => $this->productB->id,
            'variant_id' => null,
            'quantity' => 3,
            'reason' => 'Tanpa varian harus ditolak',
        ])->assertSessionHasErrors('variant_id');

        $this->assertSame(5, $this->variantB->refresh()->stock);
        $this->assertSame(7, $this->productB->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_variant_belonging_to_another_product_is_rejected(): void
    {
        $this->postAdjustment([
            'product_id' => $this->productB->id,
            'variant_id' => $this->variantC->id,
            'quantity' => 3,
            'reason' => 'Varian produk lain harus ditolak',
        ])->assertSessionHasErrors('variant_id');

        $this->assertSame(5, $this->variantB->refresh()->stock);
        $this->assertSame(20, $this->variantC->refresh()->stock);
        $this->assertSame(7, $this->productB->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_product_without_variants_cannot_use_a_variant(): void
    {
        $this->postAdjustment([
            'product_id' => $this->productA->id,
            'variant_id' => $this->variantB->id,
            'quantity' => 3,
            'reason' => 'Produk tanpa varian tidak boleh memakai varian',
        ])->assertSessionHasErrors('variant_id');

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(5, $this->variantB->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_variant_adjustment_downward_uses_variant_bucket_only(): void
    {
        $this->postAdjustment([
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'product_id' => $this->productB->id,
            'variant_id' => $this->variantB->id,
            'quantity' => null,
            'target_stock' => 2,
            'reason' => 'Opname varian kurang',
        ])->assertRedirect(route('admin.stock-movements.index'));

        $this->assertSame(2, $this->variantB->refresh()->stock);
        $this->assertSame(7, $this->productB->refresh()->stock);
        $this->assertDatabaseHas('stock_movements', [
            'product_variant_id' => $this->variantB->id,
            'type' => StockMovement::TYPE_ADJUSTMENT,
            'quantity_change' => -3,
            'stock_before' => 5,
            'stock_after' => 2,
        ]);
    }

    public function test_ledger_failure_rolls_back_stock_change_without_leaving_orphan_stock(): void
    {
        StockMovement::creating(function () {
            throw new RuntimeException('Kegagalan ledger yang dipaksakan untuk uji atomisitas.');
        });

        $this->actingAs($this->superAdmin)
            ->post(route('admin.stock-movements.store'), $this->adjustmentPayload(['quantity' => 5]))
            ->assertStatus(500);

        $this->assertSame(10, $this->productA->refresh()->stock);
        $this->assertSame(0, StockMovement::count());
    }

    public function test_recorded_snapshot_survives_later_master_product_changes(): void
    {
        $this->postAdjustment(['reason' => 'Catatan sebelum produk diganti namanya'])
            ->assertRedirect(route('admin.stock-movements.index'));

        $this->productA->update([
            'name' => 'Nama Master Setelah Penyesuaian',
            'sku' => 'MRS-ADJ-BARU',
        ]);

        $movement = StockMovement::firstOrFail();
        $this->assertSame('Produk Tanpa Varian', $movement->product_name);
        $this->assertSame('MRS-ADJ-A', $movement->product_sku);

        $this->actingAs($this->superAdmin)
            ->get(route('admin.stock-movements.index'))
            ->assertOk()
            ->assertSee('Catatan sebelum produk diganti namanya');
    }
}
