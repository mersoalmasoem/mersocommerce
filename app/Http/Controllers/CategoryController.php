<?php

namespace App\Http\Controllers;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function show(Request $request, Category $category): View
    {
        abort_unless($category->is_active, 404);

        $search = trim((string) $request->input('q', ''));

        $products = $category->products()
            ->withCount([
                'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
                'variants as variants_count',
            ])
            ->active()
            ->search($search)
            ->orderByDesc('is_featured')
            ->latest()
            ->paginate(12)
            ->withQueryString();

        $categories = Category::query()
            ->active()
            ->withCount(['products as active_products_count' => fn ($query) => $query->where('is_active', true)])
            ->orderBy('name')
            ->get();

        $category->loadCount(['products as active_products_count' => fn ($query) => $query->where('is_active', true)]);

        return view('categories.show', [
            'category' => $category,
            'products' => $products,
            'categories' => $categories,
            'search' => $search,
        ]);
    }
}
