<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminCategoryCrudTest extends TestCase
{
    use RefreshDatabase;

    private User $adminProduk;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);

        $this->adminProduk = $this->userWithRole(User::ROLE_ADMIN_PRODUK);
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
    private function fakePng(string $name = 'kategori.png', int $targetSizeKb = 0): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'merso-cat-');
        $bytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8Xw8AAwMCAO+ip1sAAAAASUVORK5CYII=');

        if ($targetSizeKb > 0) {
            $bytes .= str_repeat("\0", max(0, ($targetSizeKb * 1024) - strlen($bytes)));
        }

        file_put_contents($path, $bytes);

        return new UploadedFile($path, $name, 'image/png', UPLOAD_ERR_OK, true);
    }

    private function categoryPayload(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Kategori Uji',
            'slug' => 'kategori-uji',
            'description' => 'Deskripsi kategori uji.',
            'is_active' => '1',
        ], $overrides);
    }

    public function test_admin_produk_can_open_category_list_with_search_filter_and_product_counts(): void
    {
        Category::create([
            'name' => 'Kategori Tersembunyi',
            'slug' => 'kategori-tersembunyi',
            'is_active' => false,
        ]);

        $this->actingAs($this->adminProduk)
            ->get('/admin/categories')
            ->assertOk()
            ->assertSee('Apparel')
            ->assertSee('4')
            ->assertSee('Kelola Kategori');

        $this->actingAs($this->adminProduk)
            ->get('/admin/categories?q=Tas')
            ->assertOk()
            ->assertSee('Tas & Totebag')
            ->assertDontSee('Apparel');

        $this->actingAs($this->adminProduk)
            ->get('/admin/categories?status=inactive')
            ->assertOk()
            ->assertSee('Kategori Tersembunyi')
            ->assertDontSee('Apparel');
    }

    public function test_super_admin_can_create_category_with_auto_slug(): void
    {
        $superAdmin = $this->userWithRole(User::ROLE_SUPER_ADMIN);

        $this->actingAs($superAdmin)
            ->post('/admin/categories', $this->categoryPayload([
                'name' => 'Aksesoris Baru Uji',
                'slug' => '',
            ]))
            ->assertRedirect(route('admin.categories.edit', 'aksesoris-baru-uji'));

        $category = Category::where('slug', 'aksesoris-baru-uji')->firstOrFail();
        $this->assertSame('Aksesoris Baru Uji', $category->name);
        $this->assertTrue($category->is_active);
    }

    public function test_other_roles_customers_and_guests_cannot_access_category_crud(): void
    {
        $targets = [
            $this->userWithRole(User::ROLE_ADMIN_PESANAN),
            $this->userWithRole(User::ROLE_ADMIN_LAPORAN),
            $this->userWithRole(User::ROLE_CUSTOMER),
        ];

        foreach ($targets as $user) {
            $this->actingAs($user)->get('/admin/categories')->assertForbidden();
            $this->actingAs($user)->get('/admin/categories/create')->assertForbidden();
            $this->actingAs($user)->post('/admin/categories', $this->categoryPayload())->assertForbidden();
        }

        $this->assertSame(0, Category::where('slug', 'kategori-uji')->count());
    }

    public function test_guest_cannot_access_category_crud(): void
    {
        $this->get('/admin/categories')->assertRedirect(route('admin.login'));
        $this->post('/admin/categories', $this->categoryPayload())->assertRedirect(route('admin.login'));

        $this->assertSame(0, Category::where('slug', 'kategori-uji')->count());
    }

    public function test_category_validation_requires_name_and_unique_slug(): void
    {
        $this->actingAs($this->adminProduk)
            ->post('/admin/categories', [])
            ->assertSessionHasErrors('name');

        $apparel = Category::where('slug', 'apparel')->firstOrFail();

        $this->actingAs($this->adminProduk)
            ->post('/admin/categories', $this->categoryPayload(['slug' => $apparel->slug]))
            ->assertSessionHasErrors('slug');

        $this->actingAs($this->adminProduk)
            ->post('/admin/categories', $this->categoryPayload(['slug' => 'Slug Tidak Valid!']))
            ->assertSessionHasErrors('slug');
    }

    public function test_category_image_upload_is_stored_and_shown(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminProduk)
            ->post('/admin/categories', $this->categoryPayload([
                'image' => $this->fakePng('kategori-uji.png'),
            ]))
            ->assertRedirect(route('admin.categories.edit', 'kategori-uji'));

        $category = Category::where('slug', 'kategori-uji')->firstOrFail();
        $this->assertNotNull($category->image);
        Storage::disk('public')->assertExists($category->image);
        $this->assertStringContainsString('/storage/'.$category->image, $category->image_url);
    }

    public function test_invalid_and_oversized_category_images_are_rejected(): void
    {
        Storage::fake('public');

        $this->actingAs($this->adminProduk)
            ->post('/admin/categories', $this->categoryPayload([
                'image' => UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('image');

        $this->actingAs($this->adminProduk)
            ->post('/admin/categories', $this->categoryPayload([
                'image' => $this->fakePng('raksasa.png', 11000),
            ]))
            ->assertSessionHasErrors(['image' => 'Ukuran gambar tidak boleh melebihi 10 MB.']);

        $this->assertSame(0, Category::where('slug', 'kategori-uji')->count());
    }

    public function test_replacing_category_image_deletes_old_file_only_after_successful_update(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('categories/lama.png', 'isi-lama');

        $category = Category::create([
            'name' => 'Kategori Foto Lama',
            'slug' => 'kategori-foto-lama',
            'image' => 'categories/lama.png',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminProduk)
            ->put('/admin/categories/'.$category->slug, $this->categoryPayload([
                'name' => $category->name,
                'slug' => $category->slug,
                'is_active' => '1',
                'image' => $this->fakePng('baru.png'),
            ]))
            ->assertRedirect(route('admin.categories.edit', $category->slug));

        $category->refresh();
        $this->assertNotSame('categories/lama.png', $category->image);
        Storage::disk('public')->assertExists($category->image);
        Storage::disk('public')->assertMissing('categories/lama.png');
    }

    public function test_failed_category_update_keeps_old_image(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('categories/tetap.png', 'isi-tetap');

        $category = Category::create([
            'name' => 'Kategori Foto Tetap',
            'slug' => 'kategori-foto-tetap',
            'image' => 'categories/tetap.png',
            'is_active' => true,
        ]);
        $apparel = Category::where('slug', 'apparel')->firstOrFail();

        $this->actingAs($this->adminProduk)
            ->put('/admin/categories/'.$category->slug, $this->categoryPayload([
                'name' => $category->name,
                'slug' => $apparel->slug, // slug duplikat -> gagal
                'is_active' => '1',
                'image' => $this->fakePng('gagal.png'),
            ]))
            ->assertSessionHasErrors('slug');

        $this->assertSame('categories/tetap.png', $category->refresh()->image);
        Storage::disk('public')->assertExists('categories/tetap.png');
    }

    public function test_admin_can_edit_and_toggle_category_status(): void
    {
        $category = Category::create([
            'name' => 'Kategori Toggle',
            'slug' => 'kategori-toggle',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminProduk)
            ->post('/admin/categories/'.$category->slug.'/toggle-active')
            ->assertRedirect(route('admin.categories.index'));
        $this->assertFalse($category->refresh()->is_active);

        $this->actingAs($this->adminProduk)
            ->put('/admin/categories/'.$category->slug, $this->categoryPayload([
                'name' => 'Kategori Toggle Revisi',
                'slug' => $category->slug,
                'description' => 'Deskripsi revisi.',
                'is_active' => '1',
            ]))
            ->assertRedirect(route('admin.categories.edit', $category->slug));

        $category->refresh();
        $this->assertSame('Kategori Toggle Revisi', $category->name);
        $this->assertTrue($category->is_active);
    }

    public function test_unused_category_can_be_deleted_but_used_category_is_protected(): void
    {
        $empty = Category::create([
            'name' => 'Kategori Kosong',
            'slug' => 'kategori-kosong',
            'is_active' => true,
        ]);

        $this->actingAs($this->adminProduk)
            ->delete('/admin/categories/'.$empty->slug)
            ->assertRedirect(route('admin.categories.index'));
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);

        $apparel = Category::where('slug', 'apparel')->firstOrFail();
        $productCountBefore = Product::where('category_id', $apparel->id)->count();

        $this->actingAs($this->adminProduk)
            ->delete('/admin/categories/'.$apparel->slug)
            ->assertRedirect(route('admin.categories.index'))
            ->assertSessionHas('error');

        $this->assertTrue($apparel->refresh()->is_active);
        $this->assertSame($productCountBefore, Product::where('category_id', $apparel->id)->count());
    }

    public function test_inactive_category_is_not_offered_or_accepted_for_new_products_but_existing_product_stays_editable(): void
    {
        $inactive = Category::create([
            'name' => 'Kategori Nonaktif Uji',
            'slug' => 'kategori-nonaktif-uji',
            'is_active' => false,
        ]);

        // Dropdown form produk hanya menampilkan kategori aktif.
        $this->actingAs($this->adminProduk)
            ->get('/admin/products/create')
            ->assertOk()
            ->assertSee('Apparel')
            ->assertDontSee('Kategori Nonaktif Uji');

        // Server menolak produk baru pada kategori nonaktif.
        $apparel = Category::where('slug', 'apparel')->firstOrFail();
        $this->actingAs($this->adminProduk)
            ->post('/admin/products', [
                'name' => 'Produk di Kategori Nonaktif',
                'sku' => 'MRS-UJI-NONAKTIF',
                'category_id' => $inactive->id,
                'price' => 10000,
                'stock' => 1,
            ])
            ->assertSessionHasErrors('category_id');
        $this->assertSame(0, Product::where('sku', 'MRS-UJI-NONAKTIF')->count());

        // Produk yang sudah ada di kategori tersebut tetap bisa diedit tanpa berpindah kategori.
        $product = Product::create([
            'category_id' => $inactive->id,
            'name' => 'Produk Lama Kategori Nonaktif',
            'slug' => 'produk-lama-kategori-nonaktif',
            'sku' => 'MRS-UJI-LAMA',
            'price' => 10000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $this->actingAs($this->adminProduk)
            ->put('/admin/products/'.$product->slug, [
                'name' => 'Produk Lama Revisi',
                'sku' => $product->sku,
                'slug' => $product->slug,
                'category_id' => $inactive->id,
                'price' => 11000,
                'stock' => 4,
                'is_active' => '1',
            ])
            ->assertRedirect(route('admin.products.edit', $product->slug));

        $this->assertSame('Produk Lama Revisi', $product->refresh()->name);
        $this->assertSame($apparel->id, Category::where('slug', 'apparel')->value('id'));
    }

    public function test_storefront_category_page_and_product_pages_still_work(): void
    {
        $this->get('/categories/apparel')
            ->assertOk()
            ->assertSee('Apparel')
            ->assertSee('Kaos MERSO Signature');

        $inactive = Category::create([
            'name' => 'Kategori Mati',
            'slug' => 'kategori-mati',
            'is_active' => false,
        ]);

        $this->get('/categories/'.$inactive->slug)->assertNotFound();

        $this->get('/products/mug-keramik-bandung')->assertOk();
    }
}
