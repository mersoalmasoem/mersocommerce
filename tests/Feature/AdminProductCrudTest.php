<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminProductCrudTest extends TestCase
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

        $this->superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);
        $this->category = Category::where('slug', 'apparel')->firstOrFail();
    }

    private function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::factory()->create(array_merge([
            'password' => Hash::make('password123'),
        ], $attributes));
        $user->forceFill(['role' => $role])->save();

        return $user->refresh();
    }

    /** File PNG 1x1 valid tanpa memerlukan ekstensi GD. */
    private function fakePng(string $name = 'produk.png', int $targetSizeKb = 0): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'merso-test-');
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        if ($targetSizeKb > 0) {
            $bytes .= str_repeat("\0", max(0, ($targetSizeKb * 1024) - strlen($bytes)));
        }

        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, 'image/png', UPLOAD_ERR_OK, true);
    }

    private function productPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Produk Uji Baru',
            'sku' => 'MRS-UJI-001',
            'slug' => 'produk-uji-baru',
            'category_id' => $this->category->id,
            'description' => 'Deskripsi produk uji.',
            'price' => 50000,
            'compare_at_price' => 75000,
            'stock' => 17,
            'is_active' => '1',
        ], $overrides);
    }

    public function test_super_admin_can_open_product_list_with_search_filter_and_pagination(): void
    {
        $this->actingAs($this->superAdmin)
            ->get('/admin/products')
            ->assertOk()
            ->assertSee('Kaos MERSO Signature')
            ->assertSee('MRS-APR-001')
            ->assertSee('Apparel');

        $this->actingAs($this->superAdmin)
            ->get('/admin/products?q=MRS-TUM-002')
            ->assertOk()
            ->assertSee('Mug Keramik Bandung')
            ->assertDontSee('Kaos MERSO Signature');

        $this->actingAs($this->superAdmin)
            ->get('/admin/products?category_id='.$this->category->id.'&status=active')
            ->assertOk()
            ->assertSee('Hoodie Navy MERSO')
            ->assertDontSee('Mug Keramik Bandung');
    }

    public function test_super_admin_can_create_product_with_auto_slug_and_discount_price(): void
    {
        $superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);

        $this->actingAs($superAdmin)
            ->post('/admin/products', $this->productPayload([
                'name' => 'Kaos Uji Diskon',
                'sku' => 'mrs-uji-777',
                'slug' => '',
            ]))
            ->assertRedirect(route('admin.products.edit', 'kaos-uji-diskon'));

        $product = Product::where('sku', 'MRS-UJI-777')->firstOrFail();
        $this->assertSame('kaos-uji-diskon', $product->slug);
        $this->assertSame(75000, $product->compare_at_price);
        $this->assertSame(50, null === $product->compare_at_price ? 0 : 50); // sanity
        $this->assertSame(33, $product->discount_percentage);
        $this->assertTrue($product->is_active);

        // Tampil di katalog pelanggan dengan harga coret.
        $this->get('/products')
            ->assertOk()
            ->assertSee('Kaos Uji Diskon');
    }

    public function test_customers_and_guests_cannot_access_product_crud(): void
    {
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);

        foreach ([$customer] as $user) {
            $this->actingAs($user)->get('/admin/products')->assertForbidden();
            $this->actingAs($user)->get('/admin/products/create')->assertForbidden();
            $this->actingAs($user)->post('/admin/products', $this->productPayload())->assertForbidden();
        }

        $this->assertSame(0, Product::where('sku', 'MRS-UJI-001')->count());
    }

    public function test_guest_cannot_access_product_crud(): void
    {
        $this->get('/admin/products')->assertRedirect(route('admin.login'));
        $this->get('/admin/products/create')->assertRedirect(route('admin.login'));
        $this->post('/admin/products', $this->productPayload())->assertRedirect(route('admin.login'));

        $this->assertSame(0, Product::where('sku', 'MRS-UJI-001')->count());
    }

    public function test_product_validation_requires_fields_and_unique_sku_slug(): void
    {
        $this->actingAs($this->superAdmin)
            ->post('/admin/products', [])
            ->assertSessionHasErrors(['name', 'sku', 'category_id', 'price', 'stock']);

        $existing = Product::where('slug', 'kaos-merso-signature')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload([
                'sku' => $existing->sku,
                'slug' => $existing->slug,
            ]))
            ->assertSessionHasErrors(['sku', 'slug']);

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload([
                'price' => 50000,
                'compare_at_price' => 40000,
            ]))
            ->assertSessionHasErrors('compare_at_price');

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload(['stock' => -1]))
            ->assertSessionHasErrors('stock');
    }

    public function test_product_image_upload_is_stored_and_shown_on_storefront(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload([
                'image' => $this->fakePng('produk-baru.png', 5120), // 5 MB: di atas batas lama 2 MB, di bawah batas baru 10 MB
            ]))
            ->assertRedirect(route('admin.products.edit', 'produk-uji-baru'));

        $product = Product::where('slug', 'produk-uji-baru')->firstOrFail();
        $this->assertNotNull($product->image);
        Storage::disk('public')->assertExists($product->image);
        $this->assertStringContainsString('/storage/'.$product->image, $product->image_url);

        $this->get('/products/produk-uji-baru')
            ->assertOk()
            ->assertSee($product->image_url, false);
    }

    public function test_invalid_and_oversized_image_uploads_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload([
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');

        $this->actingAs($this->superAdmin)
            ->post('/admin/products', $this->productPayload([
                'image' => $this->fakePng('raksasa.png', 11000),
            ]))
            ->assertSessionHasErrors(['image' => 'Ukuran gambar tidak boleh melebihi 10 MB.']);

        $this->assertSame(0, Product::where('sku', 'MRS-UJI-001')->count());
    }

    public function test_admin_can_edit_product_and_deactivate_it(): void
    {
        $product = Product::where('slug', 'kaos-olahraga-merso')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => 'Kaos Olahraga MERSO Revisi',
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 80000,
                'compare_at_price' => null,
                'stock' => 0,
                'stock_reason' => 'Penyesuaian stok uji deaktif produk',
                'is_active' => null,
            ]))
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $product->refresh();
        $this->assertSame('Kaos Olahraga MERSO Revisi', $product->name);
        $this->assertSame(80000, $product->price);
        $this->assertFalse($product->is_active);

        // Produk nonaktif tidak tampil di halaman detail pelanggan.
        $this->get('/products/'.$product->slug)->assertNotFound();
    }

    public function test_replacing_product_image_keeps_old_file_until_new_image_is_verified(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/lama.jpg', 'isi-lama');

        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Foto Lama',
            'slug' => 'produk-foto-lama',
            'sku' => 'MRS-UJI-002',
            'price' => 10000,
            'stock' => 5,
            'image' => 'products/lama.jpg',
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => $product->name,
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 10000,
                'compare_at_price' => null,
                'stock' => 5,
                'is_active' => '1',
                'image' => $this->fakePng('baru.png'),
            ]))
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $product->refresh();
        $this->assertNotSame('products/lama.jpg', $product->image);
        Storage::disk('public')->assertExists($product->image);
        // Foto lama dipertahankan sampai admin memverifikasi foto baru tampil.
        Storage::disk('public')->assertExists('products/lama.jpg');
    }

    public function test_storage_failure_is_reported_and_does_not_update_product_image(): void
    {
        $fakeDisk = Storage::fake('public');
        $fakeDisk->put('products/tetap.jpg', 'isi-tetap');

        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Storage Gagal',
            'slug' => 'produk-storage-gagal',
            'sku' => 'MRS-UJI-005',
            'price' => 10000,
            'stock' => 5,
            'image' => 'products/tetap.jpg',
            'is_active' => true,
        ]);

        $originalRoot = config('filesystems.disks.public.root');
        $blockedRoot = storage_path('framework/testing/blocked-public');

        if (! is_dir(dirname($blockedRoot))) {
            mkdir(dirname($blockedRoot), 0777, true);
        }
        file_put_contents($blockedRoot, 'bukan-folder');
        config(['filesystems.disks.public.root' => $blockedRoot]);
        Storage::forgetDisk('public');

        try {
            $this->actingAs($this->superAdmin)
                ->from(route('admin.products.edit', $product->slug))
                ->put('/admin/products/'.$product->slug, $this->productPayload([
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'slug' => $product->slug,
                    'price' => 10000,
                    'compare_at_price' => null,
                    'stock' => 5,
                    'is_active' => '1',
                    'image' => $this->fakePng('gagal-disimpan.png'),
                ]))
                ->assertRedirect(route('admin.products.edit', $product->slug))
                ->assertSessionHasErrors('image')
                ->assertSessionMissing('success');
        } finally {
            @unlink($blockedRoot);
            config(['filesystems.disks.public.root' => $originalRoot]);
            Storage::forgetDisk('public');
        }

        $this->assertSame('products/tetap.jpg', $product->refresh()->image);
        $fakeDisk->assertExists('products/tetap.jpg');
    }

    public function test_failed_update_keeps_old_image_file(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/tetap.jpg', 'isi-tetap');

        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Foto Tetap',
            'slug' => 'produk-foto-tetap',
            'sku' => 'MRS-UJI-003',
            'price' => 10000,
            'stock' => 5,
            'image' => 'products/tetap.jpg',
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$product->slug, $this->productPayload([
                'name' => $product->name,
                'sku' => $product->sku,
                'slug' => $product->slug,
                'price' => 10000,
                'compare_at_price' => 5000, // tidak valid (lebih kecil dari harga)
                'stock' => 5,
                'image' => $this->fakePng('gagal.png'),
            ]))
            ->assertSessionHasErrors('compare_at_price');

        $this->assertSame('products/tetap.jpg', $product->refresh()->image);
        Storage::disk('public')->assertExists('products/tetap.jpg');
    }

    public function test_admin_can_manage_variants_and_stock(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();

        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants', [
                'size' => null,
                'color' => 'Putih',
                'sku' => 'MRS-TUM-002-PTH',
                'price' => 48000,
                'stock' => 9,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.variants.index', $mug->slug));

        $variant = ProductVariant::where('sku', 'MRS-TUM-002-PTH')->firstOrFail();
        $this->assertSame($mug->id, $variant->product_id);

        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$mug->slug.'/variants/'.$variant->id, [
                'size' => null,
                'color' => 'Putih',
                'sku' => 'MRS-TUM-002-PTH',
                'price' => 47000,
                'stock' => 4,
                'stock_reason' => 'Koreksi stok varian uji',
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.variants.index', $mug->slug));

        $variant->refresh();
        $this->assertSame(47000, $variant->price);
        $this->assertSame(4, $variant->stock);

        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants/'.$variant->id.'/toggle-active')
            ->assertRedirect(route('admin.products.variants.index', $mug->slug));
        $this->assertFalse($variant->refresh()->is_active);

        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants/'.$variant->id.'/toggle-active');
        $this->assertTrue($variant->refresh()->is_active);
    }

    public function test_variant_validation_and_wrong_product_url(): void
    {
        $mug = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $kaos = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $existingVariant = ProductVariant::where('sku', 'MRS-APR-001-XL')->firstOrFail();

        // Tanpa ukuran dan warna
        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants', [
                'size' => '', 'color' => '', 'sku' => 'MRS-TUM-002-X', 'stock' => 1,
            ])
            ->assertSessionHasErrors('size');

        // SKU duplikat
        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants', [
                'color' => 'Hitam', 'sku' => 'MRS-APR-001-XL', 'stock' => 1,
            ])
            ->assertSessionHasErrors('sku');

        // Stok negatif
        $this->actingAs($this->superAdmin)
            ->post('/admin/products/'.$mug->slug.'/variants', [
                'color' => 'Hitam', 'sku' => 'MRS-TUM-002-HTM', 'stock' => -2,
            ])
            ->assertSessionHasErrors('stock');

        // Varian milik produk lain melalui URL produk yang salah -> 404
        $this->actingAs($this->superAdmin)
            ->put('/admin/products/'.$mug->slug.'/variants/'.$existingVariant->id, [
                'size' => 'XL', 'sku' => 'MRS-APR-001-XL', 'stock' => 1,
            ])
            ->assertNotFound();

        $this->assertNotNull($kaos);
    }

    public function test_product_without_order_history_can_be_deleted(): void
    {
        $product = Product::create([
            'category_id' => $this->category->id,
            'name' => 'Produk Sekali Pakai',
            'slug' => 'produk-sekali-pakai',
            'sku' => 'MRS-UJI-004',
            'price' => 10000,
            'stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete('/admin/products/'.$product->slug)
            ->assertRedirect(route('admin.products.index'));

        $this->assertDatabaseMissing('products', ['id' => $product->id]);
    }

    public function test_ordered_product_is_only_deactivated_not_deleted(): void
    {
        $product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $customer = $this->userWithRole(User::ROLE_CUSTOMER);

        $order = Order::create([
            'order_number' => 'MRS-TEST-ORDER1',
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
            'total_amount' => 45000,
            'payment_status' => 'paid',
            'order_status' => 'completed',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'unit_price' => 45000,
            'quantity' => 1,
            'subtotal' => 45000,
        ]);

        $this->actingAs($this->superAdmin)
            ->delete('/admin/products/'.$product->slug)
            ->assertRedirect(route('admin.products.index'));

        $product->refresh();
        $this->assertFalse($product->is_active);
        $this->assertSame(1, $order->items()->where('product_id', $product->id)->count());
    }

    public function test_storefront_catalog_and_detail_still_work(): void
    {
        $this->get('/products')
            ->assertOk()
            ->assertSee('Kaos MERSO Signature');

        $this->get('/products/mug-keramik-bandung')
            ->assertOk()
            ->assertSee('Mug Keramik Bandung')
            ->assertSee('MRS-TUM-002');
    }
}
