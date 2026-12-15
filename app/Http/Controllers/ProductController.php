<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $categorySlug = trim((string) $request->input('category', ''));

        $products = Product::query()
            ->with('category')
            ->withCount([
                'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
                'variants as variants_count',
            ])
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->when($search !== '', fn ($query) => $query->search($search))
            ->when($categorySlug !== '', fn ($query) => $query->whereHas(
                'category',
                fn ($categoryQuery) => $categoryQuery->where('slug', $categorySlug),
            ))
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()
            ->active()
            ->withCount(['products as active_products_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        return view('products.index', [
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
            'selectedCategorySlug' => $categorySlug,
        ]);
    }

    public function show(Product $product): View
    {
        abort_unless($product->is_active && $product->category?->is_active, 404);

        $product->load([
            'category',
            'variants',
            'activeVariants',
            'images',
        ]);

        $variants = $product->activeVariants;

        $sizes = $variants->pluck('size')->filter()->unique()->values();
        $colors = $variants->pluck('color')->filter()->unique()->values();

        $relatedProducts = Product::query()
            ->with('category')
            ->withCount([
                'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
                'variants as variants_count',
            ])
            ->active()
            ->whereHas('category', fn ($query) => $query->active())
            ->where('category_id', $product->category_id)
            ->whereKeyNot($product->id)
            ->orderByDesc('is_featured')
            ->latest()
            ->limit(4)
            ->get();

        $iconBySlug = [
            'apparel' => 'shirt',
            'tas-totebag' => 'bag',
            'tumbler-mug' => 'cup',
            'aksesoris' => 'tag',
            'souvenir' => 'gift',
            'stationery' => 'book',
        ];

        return view('products.show', [
            'product' => $product,
            'relatedProducts' => $relatedProducts,
            'sizes' => $sizes,
            'colors' => $colors,
            'productIcon' => $iconBySlug[$product->category?->slug] ?? 'bag',
            'variantsForJs' => $variants->map(fn ($variant) => [
                'id' => $variant->id,
                'size' => $variant->size,
                'color' => $variant->color,
                'sku' => $variant->sku,
                'price' => $variant->effective_price,
                'stock' => $variant->stock,
            ])->values(),
        ]);
    }
}
