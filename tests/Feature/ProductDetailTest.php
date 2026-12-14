<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Database\Seeders\ProductVariantSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductDetailTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
        $this->seed(ProductVariantSeeder::class);
    }

    public function test_product_detail_shows_product_without_variants_using_main_price_and_stock(): void
    {
        $response = $this->get('/products/mug-keramik-bandung');

        $response->assertOk();
        $response->assertSee('Mug Keramik Bandung');
        $response->assertSee('MRS-TUM-002');
        $response->assertSee('Rp45.000');
        $response->assertSee('Stok tersedia: 35');
        $response->assertSee('Produk Terkait');
    }

    public function test_product_detail_shows_variant_options_and_special_price(): void
    {
        $response = $this->get('/products/kaos-merso-signature');

        $response->assertOk();
        $response->assertSee('Kaos MERSO Signature');
        $response->assertSee('data-variant-size="XL"', false);
        $response->assertSee('MRS-APR-001-XL');
        $response->assertSee('99000');
        $response->assertSee('Pilih Varian Dulu');
    }

    public function test_product_detail_shows_color_variants(): void
    {
        $response = $this->get('/products/topi-baseball-merso');

        $response->assertOk();
        $response->assertSee('data-variant-color="Navy"', false);
        $response->assertSee('data-variant-color="Putih"', false);
    }

    public function test_product_detail_shows_gallery_image_when_image_exists(): void
    {
        $product = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $product->images()->create([
            'image_path' => 'https://example.com/products/kaos.jpg',
            'alt_text' => 'Foto contoh kaos MERSO',
            'sort_order' => 0,
        ]);

        $this->get('/products/kaos-merso-signature')
            ->assertOk()
            ->assertSee('https://example.com/products/kaos.jpg', false)
            ->assertSee('Foto contoh kaos MERSO');
    }

    public function test_inactive_product_detail_returns_not_found(): void
    {
        $category = Category::where('slug', 'apparel')->firstOrFail();
        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Nonaktif',
            'slug' => 'produk-nonaktif',
            'sku' => 'MRS-XXX-999',
            'price' => 10000,
            'stock' => 3,
            'is_active' => false,
        ]);

        $this->get('/products/produk-nonaktif')->assertNotFound();
    }

    public function test_product_in_inactive_category_detail_returns_not_found(): void
    {
        $category = Category::create([
            'name' => 'Kategori Nonaktif',
            'slug' => 'kategori-nonaktif',
            'is_active' => false,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk di Kategori Nonaktif',
            'slug' => 'produk-kategori-nonaktif',
            'sku' => 'MRS-XXX-998',
            'price' => 10000,
            'stock' => 3,
            'is_active' => true,
        ]);

        $this->get('/products/produk-kategori-nonaktif')->assertNotFound();
    }

    public function test_catalog_links_to_product_detail(): void
    {
        $this->get('/products')
            ->assertOk()
            ->assertSee('/products/kaos-merso-signature');
    }
}
