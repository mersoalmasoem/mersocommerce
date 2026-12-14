<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductCatalogTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
    }

    public function test_catalog_page_shows_active_products(): void
    {
        $response = $this->get('/products');

        $response->assertOk();
        $response->assertSee('Katalog Produk');
        $response->assertSee('Kaos MERSO Signature');
        $response->assertSee('Rp89.000');
    }

    public function test_catalog_can_search_products_by_name(): void
    {
        $response = $this->get('/products?q=Tumbler');

        $response->assertOk();
        $response->assertSee('Tumbler MERSO 600ml');
        $response->assertDontSee('Kaos MERSO Signature');
    }

    public function test_catalog_can_filter_products_by_category(): void
    {
        $response = $this->get('/products?category=tumbler-mug');

        $response->assertOk();
        $response->assertSee('Mug Keramik Bandung');
        $response->assertDontSee('Hoodie Navy MERSO');
    }

    public function test_category_page_shows_products_of_the_category(): void
    {
        $response = $this->get('/categories/apparel');

        $response->assertOk();
        $response->assertSee('Apparel');
        $response->assertSee('Jaket Varsity');
        $response->assertDontSee('Paket Souvenir Bandung');
    }

    public function test_inactive_category_returns_not_found_and_inactive_product_is_hidden(): void
    {
        $category = Category::create([
            'name' => 'Kategori Nonaktif',
            'slug' => 'nonaktif',
            'is_active' => false,
        ]);

        Product::create([
            'category_id' => $category->id,
            'name' => 'Produk Rahasia Nonaktif',
            'slug' => 'produk-rahasia-nonaktif',
            'sku' => 'MRS-XXX-001',
            'price' => 10000,
            'stock' => 5,
            'is_active' => false,
        ]);

        $this->get('/categories/nonaktif')->assertNotFound();

        $this->get('/products')
            ->assertOk()
            ->assertDontSee('Produk Rahasia Nonaktif');
    }
}
