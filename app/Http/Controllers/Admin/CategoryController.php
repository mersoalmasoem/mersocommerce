<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CategoryController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $status = $request->input('status', 'all');

        $categories = Category::query()
            ->withCount('products')
            ->when($search !== '', fn ($query) => $query->where('name', 'like', "%{$search}%"))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.categories.index', [
            'categories' => $categories,
            'search' => $search,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.categories.create', [
            'category' => new Category,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateCategory($request);
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? null, $validated['name']);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('categories', 'public');
        }

        try {
            $category = DB::transaction(fn () => Category::create([
                ...$validated,
                'image' => $imagePath,
                'is_active' => $request->boolean('is_active', true),
            ]));
        } catch (\Throwable $e) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            throw $e;
        }

        return redirect()->route('admin.categories.edit', $category->slug)
            ->with('success', "Kategori {$category->name} berhasil ditambahkan.");
    }

    public function edit(Category $category): View
    {
        $category->loadCount('products');

        return view('admin.categories.edit', compact('category'));
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        $validated = $this->validateCategory($request, $category);
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? null, $validated['name'], $category);

        $oldImagePath = $category->image;
        $newImagePath = null;

        // Simpan gambar baru terlebih dahulu; gambar lama dihapus hanya setelah update berhasil.
        if ($request->hasFile('image')) {
            $newImagePath = $request->file('image')->store('categories', 'public');
        }

        try {
            DB::transaction(function () use ($category, $validated, $newImagePath, $request) {
                $category->fill([
                    ...$validated,
                    'is_active' => $request->boolean('is_active'),
                ]);

                if ($newImagePath) {
                    $category->image = $newImagePath;
                }

                $category->save();
            });
        } catch (\Throwable $e) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }
            throw $e;
        }

        if ($newImagePath && $oldImagePath && $oldImagePath !== $newImagePath) {
            $this->deleteLocalImage($oldImagePath);
        }

        return redirect()->route('admin.categories.edit', $category->slug)
            ->with('success', "Kategori {$category->name} berhasil diperbarui.");
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->products()->exists()) {
            return redirect()->route('admin.categories.index')
                ->with('error', "Kategori {$category->name} masih digunakan oleh produk dan tidak dapat dihapus. Pindahkan atau hapus produk pada kategori ini terlebih dahulu.");
        }

        $imagePath = $category->image;

        DB::transaction(function () use ($category) {
            $category->delete();
        });

        $this->deleteLocalImage($imagePath);

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori {$category->name} berhasil dihapus.");
    }

    public function toggleActive(Category $category): RedirectResponse
    {
        $category->update(['is_active' => ! $category->is_active]);

        $status = $category->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.categories.index')
            ->with('success', "Kategori {$category->name} berhasil {$status}.");
    }

    private function validateCategory(Request $request, ?Category $category = null): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('categories', 'slug')->ignore($category?->id)],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'image.image' => 'Berkas yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar tidak boleh melebihi 10 MB.',
        ]);
    }

    private function uniqueSlug(?string $slug, string $name, ?Category $ignoreCategory = null): string
    {
        $base = $slug ?: Str::slug($name);
        $candidate = $base;
        $suffix = 2;

        while (Category::query()
            ->where('slug', $candidate)
            ->when($ignoreCategory, fn ($query) => $query->whereKeyNot($ignoreCategory->id))
            ->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function deleteLocalImage(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
