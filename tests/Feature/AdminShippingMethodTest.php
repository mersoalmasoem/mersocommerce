<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\ShippingMethod;
use App\Models\User;
use App\Models\UserAddress;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminShippingMethodTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    /** @param array<string, mixed> $overrides */
    private function shippingPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'JNE REG Bandung',
            'code' => 'jne_reg',
            'courier_name' => 'JNE',
            'service_name' => 'REG',
            'description' => 'Layanan reguler dari Bandung.',
            'cost' => 25000,
            'estimated_delivery' => '2-3 hari kerja',
            'sort_order' => 2,
            'is_active' => '1',
        ], $overrides);
    }

    private function makeOrderFor(User $customer, ShippingMethod $shipping): Order
    {
        return Order::create([
            'order_number' => 'MRS-SHIPTEST-'.uniqid(),
            'user_id' => $customer->id,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081200000000',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => 45000,
            'shipping_cost' => (float) $shipping->cost,
            'discount_amount' => 0,
            'total_amount' => 45000 + (float) $shipping->cost,
            'shipping_method_id' => $shipping->id,
            'shipping_method_name' => $shipping->name,
            'shipping_courier_name' => $shipping->courier_name,
            'shipping_service_name' => $shipping->service_name,
            'shipping_estimated_delivery' => $shipping->estimated_delivery,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);
    }

    public function test_only_super_admin_can_access_shipping_method_management(): void
    {
        $this->get('/admin/shipping-methods')->assertRedirect(route('admin.login'));
        $this->post('/admin/shipping-methods', $this->shippingPayload())->assertRedirect(route('admin.login'));

        foreach ([User::ROLE_CUSTOMER, User::ROLE_ADMIN_PRODUK, User::ROLE_ADMIN_PESANAN, User::ROLE_ADMIN_LAPORAN] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get('/admin/shipping-methods')->assertForbidden();

            $this->actingAs($this->userWithRole($role))
                ->post('/admin/shipping-methods', $this->shippingPayload())->assertForbidden();
        }

        $this->actingAs($this->superAdmin)
            ->get('/admin/shipping-methods')
            ->assertOk()
            ->assertSee('Metode Pengiriman');

        $this->actingAs($this->superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Metode Pengiriman');

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PRODUK))
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Metode Pengiriman');
    }

    public function test_super_admin_can_create_and_update_shipping_method(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.shipping-methods.store'), $this->shippingPayload())
            ->assertRedirect();

        $method = ShippingMethod::where('code', 'jne_reg')->firstOrFail();

        $this->assertSame('JNE REG Bandung', $method->name);
        $this->assertSame('JNE', $method->courier_name);
        $this->assertSame('REG', $method->service_name);
        $this->assertSame('25000.00', (string) $method->cost);
        $this->assertSame('2-3 hari kerja', $method->estimated_delivery);
        $this->assertSame(2, $method->sort_order);
        $this->assertTrue($method->is_active);
        $this->assertSame('JNE · REG', $method->courier_service_label);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.shipping-methods.update', $method), $this->shippingPayload([
                'name' => 'JNE REG Diperbarui',
                'cost' => 0,
                'estimated_delivery' => 'Ambil di toko (diperbarui)',
                'sort_order' => 1,
            ]))
            ->assertRedirect(route('admin.shipping-methods.edit', $method));

        $method->refresh();
        $this->assertSame('JNE REG Diperbarui', $method->name);
        $this->assertSame(0.0, (float) $method->cost);
        $this->assertSame('Gratis', $method->formatted_cost);
        $this->assertSame(1, $method->sort_order);
    }

    public function test_shipping_validation_rejects_negative_cost_and_duplicate_code(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.shipping-methods.store'), $this->shippingPayload([
                'code' => 'ongkir_negatif',
                'cost' => -1000,
            ]))
            ->assertSessionHasErrors(['cost']);

        $this->assertDatabaseMissing('shipping_methods', ['code' => 'ongkir_negatif']);

        ShippingMethod::create([
            'name' => 'Kurir Pertama', 'code' => 'kurir_sama', 'cost' => 10000, 'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.shipping-methods.store'), $this->shippingPayload([
                'code' => 'kurir_sama',
            ]))
            ->assertSessionHasErrors(['code']);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.shipping-methods.store'), $this->shippingPayload([
                'name' => null,
                'code' => null,
                'cost' => null,
            ]))
            ->assertSessionHasErrors(['name', 'code', 'cost']);
    }

    public function test_toggle_active_uses_post_and_flips_status(): void
    {
        $method = ShippingMethod::create([
            'name' => 'Kurir Toggle', 'code' => 'kurir_toggle', 'cost' => 10000, 'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.shipping-methods.toggle-active', $method))
            ->assertRedirect(route('admin.shipping-methods.index'))
            ->assertSessionHas('success');

        $this->assertFalse($method->refresh()->is_active);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.shipping-methods.toggle-active', $method))
            ->assertRedirect(route('admin.shipping-methods.index'));

        $this->assertTrue($method->refresh()->is_active);
    }

    public function test_method_used_by_orders_cannot_be_deleted_and_code_cannot_change(): void
    {
        $customer = User::factory()->create();
        $method = ShippingMethod::create([
            'name' => 'Kurir Terpakai', 'code' => 'kurir_terpakai', 'courier_name' => 'SiCepat',
            'service_name' => 'BEST', 'cost' => 30000, 'estimated_delivery' => '1 hari (lama)', 'is_active' => true,
        ]);
        $this->makeOrderFor($customer, $method);

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.shipping-methods.destroy', $method))
            ->assertRedirect(route('admin.shipping-methods.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('shipping_methods', ['id' => $method->id]);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.shipping-methods.update', $method), $this->shippingPayload([
                'name' => 'Kurir Terpakai',
                'code' => 'kurir_baru',
                'courier_name' => 'SiCepat',
                'service_name' => 'BEST',
                'cost' => 30000,
            ]))
            ->assertSessionHasErrors(['code']);

        $this->assertSame('kurir_terpakai', $method->refresh()->code);
    }

    public function test_unused_method_can_be_deleted_safely(): void
    {
        $method = ShippingMethod::create([
            'name' => 'Kurir Sementara', 'code' => 'kurir_sementara', 'cost' => 5000, 'is_active' => false,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.shipping-methods.destroy', $method))
            ->assertRedirect(route('admin.shipping-methods.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('shipping_methods', ['id' => $method->id]);
    }

    public function test_index_search_by_courier_and_status_filter_and_pagination(): void
    {
        ShippingMethod::create([
            'name' => 'SiCepat BEST Bandung', 'code' => 'sicepat_best', 'courier_name' => 'SiCepat',
            'service_name' => 'BEST', 'cost' => 30000, 'is_active' => true,
        ]);
        ShippingMethod::create([
            'name' => 'AnterAja Reguler', 'code' => 'anteraja_reg', 'courier_name' => 'AnterAja',
            'service_name' => 'Reguler', 'cost' => 12000, 'is_active' => false,
        ]);

        for ($i = 1; $i <= 16; $i++) {
            ShippingMethod::create([
                'name' => 'Kurir Cadangan '.$i, 'code' => 'cadangan_'.$i, 'cost' => 1000, 'is_active' => false,
            ]);
        }

        $page = $this->actingAs($this->superAdmin)->get(route('admin.shipping-methods.index'))->assertOk();
        $this->assertCount(15, $page->viewData('shippingMethods'));
        $this->assertSame(18, $page->viewData('shippingMethods')->total());

        $this->actingAs($this->superAdmin)
            ->get(route('admin.shipping-methods.index', ['q' => 'SiCepat']))
            ->assertOk()
            ->assertSee('SiCepat BEST Bandung')
            ->assertDontSee('AnterAja Reguler');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.shipping-methods.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertSee('AnterAja Reguler')
            ->assertDontSee('SiCepat BEST Bandung');
    }

    public function test_checkout_orders_shipping_by_sort_order_and_totals_are_unchanged(): void
    {
        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);

        $customer = User::factory()->create();
        $customer->addresses()->create([
            'recipient_name' => 'Budi Santoso',
            'phone' => '081234567890',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'address_line' => 'Jl. Uji No. 1',
            'is_primary' => true,
        ]);

        // Urutan tampil ditentukan sort_order, bukan tarif termurah.
        $last = ShippingMethod::create([
            'name' => 'Kurir Murah Terakhir', 'code' => 'murah_terakhir', 'courier_name' => 'Murah',
            'service_name' => 'Hemat', 'cost' => 1000, 'estimated_delivery' => '4-5 hari', 'sort_order' => 9, 'is_active' => true,
        ]);
        $first = ShippingMethod::create([
            'name' => 'Kurir Mahal Pertama', 'code' => 'mahal_pertama', 'courier_name' => 'Mahal',
            'service_name' => 'Ekspres', 'cost' => 50000, 'estimated_delivery' => '1 hari', 'sort_order' => 1, 'is_active' => true,
        ]);
        ShippingMethod::create([
            'name' => 'Kurir Nonaktif Sembunyi', 'code' => 'nonaktif_sembunyi', 'cost' => 0, 'sort_order' => 0, 'is_active' => false,
        ]);

        $payment = PaymentMethod::create([
            'name' => 'Transfer Terkonfigurasi', 'code' => 'transfer_ok', 'type' => 'bank_transfer',
            'bank_name' => 'BCA', 'account_number' => '123', 'account_name' => 'MERSO', 'is_active' => true,
        ]);

        $product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->actingAs($customer)->post('/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        $response = $this->actingAs($customer)->get('/checkout')->assertOk();

        $content = $response->getContent();
        $this->assertLessThan(
            strpos($content, 'Kurir Murah Terakhir'),
            strpos($content, 'Kurir Mahal Pertama'),
        );
        $response->assertDontSee('Kurir Nonaktif Sembunyi');

        $this->actingAs($customer)->post('/checkout', [
            'user_address_id' => $customer->addresses()->firstOrFail()->id,
            'shipping_method_id' => $first->id,
            'payment_method_id' => $payment->id,
        ])->assertRedirect();

        $order = Order::latest('id')->firstOrFail();

        // Total tidak berubah: 45000 + ongkir metode terpilih 50000.
        $this->assertSame(45000.0, (float) $order->subtotal);
        $this->assertSame(50000.0, (float) $order->shipping_cost);
        $this->assertSame(95000.0, (float) $order->total_amount);
        $this->assertSame('Kurir Mahal Pertama', $order->shipping_method_name);
        $this->assertSame('Mahal', $order->shipping_courier_name);
        $this->assertSame('Ekspres', $order->shipping_service_name);
        $this->assertSame('1 hari', $order->shipping_estimated_delivery);

        // Mengubah metode sesudahnya tidak mengubah snapshot pesanan lama.
        $first->update([
            'name' => 'Kurir Mahal Diganti',
            'cost' => 75000,
            'estimated_delivery' => '2 hari (baru)',
        ]);

        $order->refresh();
        $this->assertSame('Kurir Mahal Pertama', $order->shipping_method_name);
        $this->assertSame('1 hari', $order->shipping_estimated_delivery);
        $this->assertSame(50000.0, (float) $order->shipping_cost);
        $this->assertSame(95000.0, (float) $order->total_amount);

        $this->assertSame($last->id, $last->refresh()->id); // metode lain tidak tersentuh
    }
}
