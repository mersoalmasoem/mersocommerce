<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'categories' => $this->databaseCategories(),
            'featuredProducts' => $this->databaseFeaturedProducts(),
            'latestProducts' => $this->databaseLatestProducts(),
        ]);
    }

    /**
     * Kategori aktif dari database beserta jumlah produk aktif di dalamnya.
     * Ikon/gradasi kartu hanya hiasan tampilan yang dirotasi dari palet tema.
     *
     * @return Collection<int, array<string, mixed>>
     */
    private function databaseCategories()
    {
        if (! Schema::hasTable('categories')) {
            return collect();
        }

        $iconBySlug = [
            'apparel' => 'shirt',
            'tas-totebag' => 'bag',
            'tumbler-mug' => 'cup',
            'aksesoris' => 'tag',
            'souvenir' => 'gift',
            'stationery' => 'book',
        ];

        $gradients = [
            ['#1D5BA8', '#303489'],
            ['#E9F5FC', '#1D5BA8'],
            ['#303489', '#1D5BA8'],
            ['#1D5BA8', '#7FB3E8'],
            ['#E9F5FC', '#303489'],
            ['#7FB3E8', '#303489'],
        ];

        return Category::query()
            ->active()
            ->withCount(['products as products_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('id')
            ->get()
            ->map(fn (Category $category, int $index) => [
                'name' => $category->name,
                'slug' => $category->slug,
                'count' => (int) $category->products_count,
                'description' => $category->description ?? '',
                'icon' => $iconBySlug[$category->slug] ?? 'bag',
                'gradient' => $gradients[$index % count($gradients)],
            ])
            ->values();
    }

    private function databaseFeaturedProducts()
    {
        if (! Schema::hasTable('products')) {
            return collect();
        }

        return Product::query()
            ->with(['category', 'images'])
            ->withCount([
                'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
                'variants as variants_count',
            ])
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
            ->withCount([
                'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
                'variants as variants_count',
            ])
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->latest()
            ->orderByDesc('id')
            ->limit(4)
            ->get();
    }
}
