<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $categories = [
            ['name' => 'Apparel', 'slug' => 'apparel', 'count' => 4, 'description' => 'Kaos, hoodie & jaket', 'icon' => 'shirt', 'gradient' => ['#1D5BA8', '#303489']],
            ['name' => 'Tas & Totebag', 'slug' => 'tas-totebag', 'count' => 3, 'description' => 'Totebag kanvas & pouch', 'icon' => 'bag', 'gradient' => ['#E9F5FC', '#1D5BA8']],
            ['name' => 'Tumbler & Mug', 'slug' => 'tumbler-mug', 'count' => 3, 'description' => 'Teman harianmu', 'icon' => 'cup', 'gradient' => ['#303489', '#1D5BA8']],
            ['name' => 'Aksesoris', 'slug' => 'aksesoris', 'count' => 3, 'description' => 'Topi, gantungan kunci & pin', 'icon' => 'tag', 'gradient' => ['#1D5BA8', '#7FB3E8']],
            ['name' => 'Souvenir', 'slug' => 'souvenir', 'count' => 3, 'description' => 'Oleh-oleh khas Bandung', 'icon' => 'gift', 'gradient' => ['#303489', '#1D5BA8']],
            ['name' => 'Stationery', 'slug' => 'stationery', 'count' => 3, 'description' => 'Notebook & stiker pack', 'icon' => 'book', 'gradient' => ['#7FB3E8', '#303489']],
        ];

        // Utamakan produk database (termasuk foto utama aslinya) agar homepage konsisten
        // dengan katalog dan detail. Bila database belum terisi, pakai data dummy lama.
        $featuredProducts = $this->databaseFeaturedProducts();
        if ($featuredProducts->isEmpty()) {
            $featuredProducts = $this->dummyFeaturedProducts();
        }

        $latestProducts = $this->databaseLatestProducts();
        if ($latestProducts->isEmpty()) {
            $latestProducts = $this->dummyLatestProducts();
        }

        return view('home', compact('categories', 'featuredProducts', 'latestProducts'));
    }

    private function databaseFeaturedProducts()
    {
        if (! Schema::hasTable('products')) {
            return collect();
        }

        return Product::query()
            ->with(['category', 'images'])
            ->active()
            ->featured()
            ->whereHas('category', fn ($query) => $query->active())
            ->orderBy('id')
            ->limit(4)
            ->get();
    }

    private function databaseLatestProducts()
    {
        if (! Schema::hasTable('products')) {
            return collect();
        }

        return Product::query()
            ->with(['category', 'images'])
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->latest()
            ->orderByDesc('id')
            ->limit(4)
            ->get();
    }

    private function dummyFeaturedProducts(): array
    {
        return [
            $this->product('Kaos MERSO Signature', 'Apparel', 89000, 129000, 4.9, 312, 'Terlaris', 'shirt', ['#E9F5FC', '#CFE9F7']),
            $this->product('Totebag Kanvas Al-Ma\'soem', 'Tas & Totebag', 65000, 85000, 4.8, 428, 'Unggulan', 'bag', ['#E9F5FC', '#FFFFFF']),
            $this->product('Tumbler MERSO 600ml', 'Tumbler & Mug', 79000, 99000, 4.9, 256, 'Promo', 'cup', ['#CFE9F7', '#E9F5FC']),
            $this->product('Hoodie Navy MERSO', 'Apparel', 185000, 249000, 4.9, 187, 'Premium', 'shirt', ['#303489', '#1D5BA8']),
        ];
    }

    private function dummyLatestProducts(): array
    {
        return [
            $this->product('Mug Keramik Bandung', 'Tumbler & Mug', 45000, null, 4.7, 98, 'Baru', 'cup', ['#E9F5FC', '#FFFFFF']),
            $this->product('Topi Baseball MERSO', 'Aksesoris', 55000, 75000, 4.8, 143, 'Baru', 'tag', ['#CFE9F7', '#E9F5FC']),
            $this->product('Notebook Spiral A5', 'Stationery', 35000, null, 4.8, 76, 'Baru', 'book', ['#FFFFFF', '#E9F5FC']),
            $this->product('Paket Souvenir Bandung', 'Souvenir', 99000, 135000, 5.0, 64, 'Baru', 'gift', ['#E9F5FC', '#CFE9F7']),
        ];
    }

    private function product(string $name, string $category, int $price, ?int $originalPrice, float $rating, int $sold, string $badge, string $icon, array $gradient): array
    {
        return [
            'name' => $name,
            'category' => $category,
            'price' => $price,
            'originalPrice' => $originalPrice,
            'rating' => $rating,
            'sold' => $sold,
            'badge' => $badge,
            'icon' => $icon,
            'gradient' => $gradient,
            'description' => 'Produk resmi MERSO Merchandise & Souvenir Al-Ma\'soem Bandung.',
        ];
    }
}
