<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\ProductSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProductImageUrlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CategorySeeder::class);
        $this->seed(ProductSeeder::class);
    }

    public function test_product_with_existing_image_file_shows_photo_on_home_catalog_and_detail(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('products/kaos-unggulan.jpg', 'fake-image-bytes');

        $product = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $product->update(['image' => 'products/kaos-unggulan.jpg']);

        // Accessor menghasilkan URL berbasis request saat ini.
        $this->assertSame(url('/storage/products/kaos-unggulan.jpg'), $product->refresh()->image_url);

        $expectedSrc = '/storage/products/kaos-unggulan.jpg';

        $this->get('/')
            ->assertOk()
            ->assertSee($expectedSrc, false);

        $this->get('/products')
            ->assertOk()
            ->assertSee($expectedSrc, false);

        $this->get('/products/kaos-merso-signature')
            ->assertOk()
            ->assertSee($expectedSrc, false);
    }

    public function test_product_with_missing_image_file_shows_placeholder_not_broken_image(): void
    {
        Storage::fake('public'); // disk kosong: file tidak ditemukan

        $product = Product::where('slug', 'kaos-merso-signature')->firstOrFail();
        $product->update(['image' => 'products/foto-tidak-ada.jpg']);

        $this->assertNull($product->refresh()->image_url);

        $this->get('/products/kaos-merso-signature')
            ->assertOk()
            ->assertSee('Foto produk segera hadir')
            ->assertDontSee('/storage/products/foto-tidak-ada.jpg', false);

        $this->get('/products')
            ->assertOk()
            ->assertDontSee('/storage/products/foto-tidak-ada.jpg', false);
    }

    public function test_product_without_image_shows_placeholder_on_detail(): void
    {
        Storage::fake('public');

        $product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $this->assertNull($product->image);
        $this->assertNull($product->image_url);

        $this->get('/products/mug-keramik-bandung')
            ->assertOk()
            ->assertSee('Foto produk segera hadir');

        $this->get('/products?q=Mug+Keramik')
            ->assertOk()
            ->assertSee('Mug Keramik Bandung');
    }

    public function test_gallery_image_with_missing_file_is_filtered_out(): void
    {
        Storage::fake('public');

        $product = Product::where('slug', 'mug-keramik-bandung')->firstOrFail();
        $product->images()->create([
            'image_path' => 'products/galeri-hilang.jpg',
            'alt_text' => 'Galeri yang hilang',
            'sort_order' => 0,
        ]);

        $this->get('/products/mug-keramik-bandung')
            ->assertOk()
            ->assertSee('Foto produk segera hadir')
            ->assertDontSee('/storage/products/galeri-hilang.jpg', false);
    }
}
