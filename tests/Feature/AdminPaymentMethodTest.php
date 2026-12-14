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
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminPaymentMethodTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    /** @param array<string, mixed> $overrides */
    private function bankPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Transfer BCA MERSO',
            'code' => 'transfer_bca',
            'type' => 'bank_transfer',
            'bank_name' => 'BCA',
            'account_number' => '1234567890',
            'account_name' => 'MERSO Al-Masoem',
            'instructions' => 'Transfer tepat sampai tiga digit terakhir sesuai total.',
            'is_active' => '1',
            'sort_order' => 1,
        ], $overrides);
    }

    private function makeOrderFor(User $customer, PaymentMethod $payment): Order
    {
        return Order::create([
            'order_number' => 'MRS-PAYTEST-'.uniqid(),
            'user_id' => $customer->id,
            'recipient_name' => 'Pelanggan Uji',
            'recipient_phone' => '081200000000',
            'shipping_address' => 'Jl. Uji No. 1',
            'province' => 'Jawa Barat',
            'city' => 'Bandung',
            'district' => 'Coblong',
            'village' => 'Dago',
            'subtotal' => 45000,
            'shipping_cost' => 0,
            'discount_amount' => 0,
            'total_amount' => 45000,
            'payment_method_id' => $payment->id,
            'payment_method_name' => $payment->name,
            'payment_status' => 'pending',
            'order_status' => 'pending',
        ]);
    }

    public function test_only_super_admin_can_access_payment_method_management(): void
    {
        $this->get('/admin/payment-methods')->assertRedirect(route('admin.login'));
        $this->post('/admin/payment-methods', $this->bankPayload())->assertRedirect(route('admin.login'));

        foreach ([User::ROLE_CUSTOMER, User::ROLE_ADMIN_PRODUK, User::ROLE_ADMIN_PESANAN, User::ROLE_ADMIN_LAPORAN] as $role) {
            $this->actingAs($this->userWithRole($role))
                ->get('/admin/payment-methods')->assertForbidden();

            $this->actingAs($this->userWithRole($role))
                ->post('/admin/payment-methods', $this->bankPayload())->assertForbidden();
        }

        $this->actingAs($this->superAdmin)
            ->get('/admin/payment-methods')
            ->assertOk()
            ->assertSee('Metode Pembayaran');

        $this->actingAs($this->superAdmin)
            ->get('/admin')
            ->assertOk()
            ->assertSee('Metode Pembayaran');

        $this->actingAs($this->userWithRole(User::ROLE_ADMIN_PRODUK))
            ->get('/admin')
            ->assertOk()
            ->assertDontSee('Metode Pembayaran');
    }

    public function test_super_admin_can_create_complete_bank_transfer_method(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), $this->bankPayload())
            ->assertRedirect();

        $method = PaymentMethod::where('code', 'transfer_bca')->firstOrFail();

        $this->assertSame('Transfer BCA MERSO', $method->name);
        $this->assertSame('bank_transfer', $method->type);
        $this->assertSame('BCA', $method->bank_name);
        $this->assertSame('1234567890', $method->account_number);
        $this->assertSame('MERSO Al-Masoem', $method->account_name);
        $this->assertTrue($method->is_active);
        $this->assertTrue($method->is_configured);
        $this->assertNull($method->qris_image);
    }

    public function test_super_admin_can_create_qris_and_ewallet_and_cod_methods(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'QRIS MERSO',
                'code' => 'qris_merso',
                'type' => 'qris',
                'bank_name' => 'Harus Dikosongkan',
                'account_number' => '999',
                'instructions' => 'Pindai QRIS berikut.',
                'is_active' => '1',
                'qris_image' => UploadedFile::fake()->image('qris.png'),
            ])
            ->assertRedirect();

        $qris = PaymentMethod::where('code', 'qris_merso')->firstOrFail();
        $this->assertSame('qris', $qris->type);
        $this->assertNotNull($qris->qris_image);
        $this->assertTrue($qris->is_configured);
        $this->assertTrue(Storage::disk('public')->exists($qris->qris_image));
        $this->assertNull($qris->bank_name);
        $this->assertNull($qris->account_number);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'OVO MERSO',
                'code' => 'ovo_merso',
                'type' => 'e_wallet',
                'account_number' => '081234567890',
                'account_name' => 'MERSO',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $ewallet = PaymentMethod::where('code', 'ovo_merso')->firstOrFail();
        $this->assertTrue($ewallet->is_configured);
        $this->assertNull($ewallet->bank_name);
        $this->assertNull($ewallet->qris_image);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'COD Bandung',
                'code' => 'cod_bandung',
                'type' => 'cod',
                'instructions' => 'Bayar tunai saat pesanan diterima.',
                'is_active' => '1',
            ])
            ->assertRedirect();

        $cod = PaymentMethod::where('code', 'cod_bandung')->firstOrFail();
        $this->assertTrue($cod->is_configured);
    }

    public function test_active_methods_must_be_complete_but_incomplete_methods_may_be_saved_inactive(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), $this->bankPayload([
                'code' => 'transfer_incomplete',
                'bank_name' => null,
                'account_number' => null,
                'account_name' => null,
            ]))
            ->assertSessionHasErrors(['bank_name', 'account_number', 'account_name']);

        $this->assertDatabaseMissing('payment_methods', ['code' => 'transfer_incomplete']);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'QRIS Baru',
                'code' => 'qris_baru',
                'type' => 'qris',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['qris_image']);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'E-Wallet Baru',
                'code' => 'ewallet_baru',
                'type' => 'e_wallet',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['account_number', 'account_name']);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'COD Baru',
                'code' => 'cod_baru',
                'type' => 'cod',
                'is_active' => '1',
            ])
            ->assertSessionHasErrors(['instructions']);

        // Nonaktif boleh disimpan walau belum lengkap.
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), $this->bankPayload([
                'code' => 'transfer_draft',
                'bank_name' => null,
                'account_number' => null,
                'account_name' => null,
                'is_active' => null,
            ]))
            ->assertRedirect();

        $draft = PaymentMethod::where('code', 'transfer_draft')->firstOrFail();
        $this->assertFalse($draft->is_active);
        $this->assertFalse($draft->is_configured);
    }

    public function test_failed_active_save_cleans_up_uploaded_qris_file(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), $this->bankPayload([
                'code' => 'transfer_gagal',
                'bank_name' => null,
                'qris_image' => UploadedFile::fake()->image('qris.png'),
            ]))
            ->assertSessionHasErrors(['bank_name']);

        $this->assertSame([], Storage::disk('public')->allFiles('payment-methods'));
    }

    public function test_qris_upload_validation_rejects_non_images_and_oversized_files(): void
    {
        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'QRIS Salah Format',
                'code' => 'qris_salah_format',
                'type' => 'qris',
                'is_active' => '1',
                'qris_image' => UploadedFile::fake()->create('qris.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors(['qris_image']);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'QRIS Kebesaran',
                'code' => 'qris_kebesaran',
                'type' => 'qris',
                'is_active' => '1',
                'qris_image' => UploadedFile::fake()->image('qris-besar.png')->size(11264),
            ])
            ->assertSessionHasErrors(['qris_image']);
    }

    public function test_replacing_qris_image_keeps_order_snapshot_copy_and_removes_old_method_file(): void
    {
        Storage::disk('public')->put('payment-methods/qris-lama.png', 'isi-lama');

        $qris = PaymentMethod::create([
            'name' => 'QRIS Utama',
            'code' => 'qris_utama',
            'type' => 'qris',
            'instructions' => 'Pindai untuk membayar.',
            'qris_image' => 'payment-methods/qris-lama.png',
            'is_active' => true,
        ]);

        // Salinan snapshot milik pesanan (seperti dibuat CheckoutService Tahap 1).
        Storage::disk('public')->put('payment-qris/MRS-TEST-QRIS.png', 'isi-snapshot');
        $customer = User::factory()->create();
        $order = $this->makeOrderFor($customer, $qris);
        $order->update(['qris_image' => 'payment-qris/MRS-TEST-QRIS.png']);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.update', $qris), [
                '_method' => 'PUT',
                'name' => 'QRIS Utama',
                'code' => 'qris_utama',
                'type' => 'qris',
                'instructions' => 'Pindai QRIS baru.',
                'is_active' => '1',
                'qris_image' => UploadedFile::fake()->image('qris-baru.png'),
            ])
            ->assertRedirect(route('admin.payment-methods.edit', $qris));

        $fresh = $qris->refresh();
        $this->assertNotSame('payment-methods/qris-lama.png', $fresh->qris_image);
        $this->assertTrue(Storage::disk('public')->exists($fresh->qris_image));

        // File lama milik metode terhapus, salinan snapshot pesanan TIDAK ikut terhapus.
        $this->assertFalse(Storage::disk('public')->exists('payment-methods/qris-lama.png'));
        $this->assertTrue(Storage::disk('public')->exists('payment-qris/MRS-TEST-QRIS.png'));
        $this->assertSame('payment-qris/MRS-TEST-QRIS.png', $order->refresh()->qris_image);
    }

    public function test_toggle_active_requires_complete_configuration(): void
    {
        $complete = PaymentMethod::create([
            'name' => 'Transfer Lengkap', 'code' => 'transfer_lengkap', 'type' => 'bank_transfer',
            'bank_name' => 'BCA', 'account_number' => '123', 'account_name' => 'MERSO', 'is_active' => false,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.toggle-active', $complete))
            ->assertRedirect(route('admin.payment-methods.index'))
            ->assertSessionHas('success');

        $this->assertTrue($complete->refresh()->is_active);

        $incomplete = PaymentMethod::create([
            'name' => 'Transfer Draft', 'code' => 'transfer_draft2', 'type' => 'bank_transfer',
            'is_active' => false,
        ]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.toggle-active', $incomplete))
            ->assertRedirect(route('admin.payment-methods.index'))
            ->assertSessionHas('error');

        $this->assertFalse($incomplete->refresh()->is_active);
    }

    public function test_method_used_by_orders_cannot_be_deleted_and_code_cannot_change(): void
    {
        $customer = User::factory()->create();
        $method = PaymentMethod::create([
            'name' => 'Transfer Terpakai', 'code' => 'transfer_terpakai', 'type' => 'bank_transfer',
            'bank_name' => 'BCA', 'account_number' => '123', 'account_name' => 'MERSO', 'is_active' => true,
        ]);
        $this->makeOrderFor($customer, $method);

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.payment-methods.destroy', $method))
            ->assertRedirect(route('admin.payment-methods.index'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('payment_methods', ['id' => $method->id]);

        $this->actingAs($this->superAdmin)
            ->put(route('admin.payment-methods.update', $method), $this->bankPayload([
                'name' => 'Transfer Terpakai',
                'code' => 'kode_baru',
                'bank_name' => 'BCA',
                'account_number' => '123',
                'account_name' => 'MERSO',
            ]))
            ->assertSessionHasErrors(['code']);

        $this->assertSame('transfer_terpakai', $method->refresh()->code);
    }

    public function test_unused_method_can_be_deleted_safely(): void
    {
        Storage::disk('public')->put('payment-methods/qris-hapus.png', 'isi');

        $method = PaymentMethod::create([
            'name' => 'QRIS Sementara', 'code' => 'qris_sementara', 'type' => 'qris',
            'instructions' => 'Pindai.', 'qris_image' => 'payment-methods/qris-hapus.png', 'is_active' => false,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete(route('admin.payment-methods.destroy', $method))
            ->assertRedirect(route('admin.payment-methods.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('payment_methods', ['id' => $method->id]);
        $this->assertFalse(Storage::disk('public')->exists('payment-methods/qris-hapus.png'));
    }

    public function test_code_must_be_unique(): void
    {
        PaymentMethod::create(['name' => 'QRIS Pertama', 'code' => 'qris_sama', 'type' => 'qris', 'is_active' => false]);

        $this->actingAs($this->superAdmin)
            ->post(route('admin.payment-methods.store'), [
                'name' => 'QRIS Kedua',
                'code' => 'qris_sama',
                'type' => 'qris',
                'is_active' => '0',
            ])
            ->assertSessionHasErrors(['code']);
    }

    public function test_index_search_filters_and_pagination(): void
    {
        PaymentMethod::create([
            'name' => 'Transfer BCA Utama', 'code' => 'transfer_bca_utama', 'type' => 'bank_transfer',
            'bank_name' => 'BCA', 'account_number' => '1', 'account_name' => 'MERSO', 'is_active' => true,
        ]);
        PaymentMethod::create([
            'name' => 'QRIS Toko', 'code' => 'qris_toko', 'type' => 'qris',
            'instructions' => 'Pindai QRIS.', 'is_active' => false,
        ]);

        for ($i = 1; $i <= 16; $i++) {
            PaymentMethod::create([
                'name' => 'Metode Cadangan '.$i,
                'code' => 'cadangan_'.$i,
                'type' => 'other',
                'instructions' => 'Instruksi cadangan.',
                'is_active' => false,
            ]);
        }

        $page = $this->actingAs($this->superAdmin)->get(route('admin.payment-methods.index'))->assertOk();
        $this->assertCount(15, $page->viewData('paymentMethods'));
        $this->assertSame(18, $page->viewData('paymentMethods')->total());

        $this->actingAs($this->superAdmin)
            ->get(route('admin.payment-methods.index', ['q' => 'BCA']))
            ->assertOk()
            ->assertSee('Transfer BCA Utama')
            ->assertDontSee('QRIS Toko');

        $this->actingAs($this->superAdmin)
            ->get(route('admin.payment-methods.index', ['type' => 'qris', 'status' => 'inactive']))
            ->assertOk()
            ->assertSee('QRIS Toko')
            ->assertDontSee('Transfer BCA Utama');
    }

    public function test_checkout_only_shows_active_and_configured_payment_methods(): void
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
        ShippingMethod::create([
            'name' => 'Ambil di Toko', 'cost' => 0, 'is_active' => true,
        ]);

        PaymentMethod::create([
            'name' => 'Transfer Terkonfigurasi', 'code' => 'transfer_ok', 'type' => 'bank_transfer',
            'bank_name' => 'BCA', 'account_number' => '123', 'account_name' => 'MERSO', 'is_active' => true,
        ]);
        PaymentMethod::create([
            'name' => 'Transfer Belum Lengkap', 'code' => 'transfer_belum', 'type' => 'bank_transfer',
            'account_number' => '123', 'is_active' => true,
        ]);
        PaymentMethod::create([
            'name' => 'Transfer Nonaktif Lengkap', 'code' => 'transfer_nonaktif', 'type' => 'bank_transfer',
            'bank_name' => 'BRI', 'account_number' => '456', 'account_name' => 'MERSO', 'is_active' => false,
        ]);

        $product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->actingAs($customer)->post('/cart/items', [
            'product_id' => $product->id,
            'quantity' => 1,
        ])->assertRedirect(route('cart.index'));

        $this->actingAs($customer)
            ->get('/checkout')
            ->assertOk()
            ->assertSee('Transfer Terkonfigurasi')
            ->assertDontSee('Transfer Belum Lengkap')
            ->assertDontSee('Transfer Nonaktif Lengkap');
    }
}
