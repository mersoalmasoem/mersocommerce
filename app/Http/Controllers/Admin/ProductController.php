<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function __construct(private readonly StockMovementService $stockMovements) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->input('q', ''));
        $categoryId = $request->input('category_id');
        $status = $request->input('status', 'all');

        $products = Product::query()
            ->with('category')
            ->withCount([
                'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
                'orderItems as order_items_count',
            ])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('sku', 'like', "%{$search}%");
            }))
            ->when($categoryId !== null && $categoryId !== '', fn ($query) => $query->where('category_id', $categoryId))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.products.index', [
            'products' => $products,
            'categories' => Category::query()->orderBy('name')->get(),
            'search' => $search,
            'selectedCategoryId' => $categoryId,
            'selectedStatus' => $status,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.create', [
            'product' => new Product,
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateProduct($request);
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? null, $validated['name']);
        $validated['sku'] = strtoupper(trim($validated['sku']));

        $imagePath = null;
        if ($imageFile = $this->imageUploadFrom($request)) {
            $imagePath = $this->storeProductImage($imageFile);
        }

        try {
            $product = DB::transaction(function () use ($validated, $imagePath, $request) {
                $attributes = $validated;
                unset($attributes['stock'], $attributes['stock_reason'], $attributes['image']);
                $attributes['stock'] = 0;

                $created = Product::create([
                    ...$attributes,
                    'image' => $imagePath,
                    'is_active' => $request->boolean('is_active'),
                    'is_featured' => $request->boolean('is_featured'),
                ]);

                if ((int) $validated['stock'] > 0) {
                    $this->stockMovements->applyToProduct(
                        $created->id,
                        (int) $validated['stock'],
                        StockMovement::TYPE_OPENING_BALANCE,
                        'Stok awal produk baru',
                        $request->user(),
                    );
                }

                return $created;
            });
        } catch (\Throwable $e) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            throw $e;
        }

        return redirect()->route('admin.products.edit', $product->slug)
            ->with('success', "Produk {$product->name} berhasil ditambahkan.");
    }

    public function edit(Product $product): View
    {
        $product->load('category');
        $product->loadCount([
            'variants as active_variants_count' => fn ($query) => $query->where('is_active', true),
            'orderItems as order_items_count',
        ]);

        return view('admin.products.edit', [
            'product' => $product,
            'categories' => Category::active()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validateProduct($request, $product);
        $validated['slug'] = $this->uniqueSlug($validated['slug'] ?? null, $validated['name'], $product);
        $validated['sku'] = strtoupper(trim($validated['sku']));

        $newImagePath = null;

        // Simpan foto baru terlebih dahulu dan pastikan benar-benar ada di disk.
        if ($imageFile = $this->imageUploadFrom($request)) {
            $newImagePath = $this->storeProductImage($imageFile);
        }

        $targetStock = (int) $validated['stock'];

        try {
            $updatedProduct = DB::transaction(function () use ($product, $validated, $newImagePath, $request, $targetStock) {
                // Kunci baris terkini: delta stok dihitung terhadap nilai aktual di
                // database, bukan nilai lama yang tampil saat form dimuat.
                $locked = Product::query()->lockForUpdate()->findOrFail($product->id);
                $currentStock = (int) $locked->stock;
                $hasVariants = $locked->variants()->exists();

                $attributes = $validated;
                unset($attributes['stock'], $attributes['stock_reason'], $attributes['image']);

                $locked->fill([
                    ...$attributes,
                    'is_active' => $request->boolean('is_active'),
                    'is_featured' => $request->boolean('is_featured'),
                ]);

                if ($newImagePath) {
                    $locked->image = $newImagePath;
                }

                $locked->save();

                // Produk ber-varian tidak mengubah stok utama lewat form produk.
                if (! $hasVariants && $targetStock !== $currentStock) {
                    $reason = trim((string) ($validated['stock_reason'] ?? ''));

                    if ($reason === '') {
                        throw ValidationException::withMessages([
                            'stock_reason' => 'Alasan perubahan stok wajib diisi.',
                        ]);
                    }

                    $this->stockMovements->applyToProduct(
                        $locked->id,
                        $targetStock - $currentStock,
                        StockMovement::TYPE_ADJUSTMENT,
                        $reason,
                        $request->user(),
                    );
                }

                return $locked;
            });
        } catch (\Throwable $e) {
            if ($newImagePath) {
                Storage::disk('public')->delete($newImagePath);
            }
            throw $e;
        }

        // Foto lama sengaja tidak dihapus otomatis di sini. Admin harus memastikan
        // foto baru benar-benar tampil lebih dulu; penghapusan manual bisa dilakukan
        // setelah verifikasi agar foto lama tetap tersedia untuk rollback.

        return redirect()->route('admin.products.edit', $updatedProduct->slug)
            ->with('success', "Produk {$updatedProduct->name} berhasil diperbarui.");
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->orderItems()->exists()) {
            $product->update(['is_active' => false]);

            return redirect()->route('admin.products.index')
                ->with('success', "Produk {$product->name} memiliki riwayat pesanan sehingga hanya dinonaktifkan, bukan dihapus. Riwayat order_items tetap aman.");
        }

        $imagePaths = collect([$product->image])
            ->merge($product->images()->pluck('image_path'))
            ->filter()
            ->unique()
            ->values();

        DB::transaction(function () use ($product) {
            $product->delete();
        });

        foreach ($imagePaths as $path) {
            $this->deleteLocalImage($path);
        }

        return redirect()->route('admin.products.index')
            ->with('success', "Produk {$product->name} berhasil dihapus.");
    }

    public function toggleActive(Product $product): RedirectResponse
    {
        $product->update(['is_active' => ! $product->is_active]);

        $status = $product->is_active ? 'diaktifkan' : 'dinonaktifkan';

        return redirect()->route('admin.products.index')
            ->with('success', "Produk {$product->name} berhasil {$status}.");
    }

    private function validateProduct(Request $request, ?Product $product = null): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sku' => ['required', 'string', 'max:100', Rule::unique('products', 'sku')->ignore($product?->id)],
            'category_id' => ['required', 'integer', 'exists:categories,id'],
            'slug' => ['nullable', 'string', 'max:255', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('products', 'slug')->ignore($product?->id)],
            'description' => ['nullable', 'string', 'max:5000'],
            'price' => ['required', 'integer', 'min:0'],
            'compare_at_price' => ['nullable', 'integer', 'min:0', 'gt:price'],
            'stock' => ['required', 'integer', 'min:0'],
            'stock_reason' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
            'is_featured' => ['nullable', 'boolean'],
            'image' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ], [
            'image.image' => 'Berkas yang diunggah harus berupa gambar.',
            'image.mimes' => 'Format gambar harus JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar tidak boleh melebihi 10 MB.',
        ]);

        // Kategori nonaktif tidak dapat dipilih untuk produk baru atau produk yang berpindah kategori.
        // Produk lama yang kategorinya baru saja dinonaktifkan tetap dapat diedit tanpa mengubah kategori.
        $isKeepingCurrentCategory = $product && (int) $validated['category_id'] === (int) $product->category_id;

        if (! $isKeepingCurrentCategory && ! Category::active()->whereKey($validated['category_id'])->exists()) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'category_id' => 'Kategori tidak aktif atau tidak ditemukan. Pilih kategori aktif terlebih dahulu.',
            ]);
        }

        return $validated;
    }

    private function uniqueSlug(?string $slug, string $name, ?Product $ignoreProduct = null): string
    {
        $base = $slug ?: Str::slug($name);
        $candidate = $base;
        $suffix = 2;

        while (Product::query()
            ->where('slug', $candidate)
            ->when($ignoreProduct, fn ($query) => $query->whereKeyNot($ignoreProduct->id))
            ->exists()) {
            $candidate = $base.'-'.$suffix;
            $suffix++;
        }

        return $candidate;
    }

    private function imageUploadFrom(Request $request): ?UploadedFile
    {
        $file = $request->file('image');

        if (! $file instanceof UploadedFile) {
            return null;
        }

        if (! $file->isValid()) {
            $message = match ($file->getError()) {
                UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'Ukuran gambar melebihi batas upload server. Perkecil gambar atau naikkan upload_max_filesize/post_max_size.',
                UPLOAD_ERR_PARTIAL => 'Gambar hanya terunggah sebagian. Silakan unggah ulang.',
                UPLOAD_ERR_NO_FILE => null,
                default => 'Gambar gagal diunggah ke server. Silakan coba lagi.',
            };

            if ($message !== null) {
                throw ValidationException::withMessages(['image' => $message]);
            }

            return null;
        }

        return $file;
    }

    private function storeProductImage(UploadedFile $file): string
    {
        try {
            $path = $file->store('products', 'public');
        } catch (\Throwable $e) {
            report($e);

            throw ValidationException::withMessages([
                'image' => 'Gambar gagal disimpan di server. Periksa izin tulis folder storage/app/public/products.',
            ]);
        }

        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            if (is_string($path) && $path !== '') {
                Storage::disk('public')->delete($path);
            }

            throw ValidationException::withMessages([
                'image' => 'Gambar gagal disimpan di server. Periksa izin tulis folder storage/app/public/products.',
            ]);
        }

        return $path;
    }

    private function deleteLocalImage(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}
