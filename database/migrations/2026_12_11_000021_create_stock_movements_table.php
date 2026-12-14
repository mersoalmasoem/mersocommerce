<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->string('product_name');
            $table->string('product_sku');
            $table->foreignId('product_variant_id')->nullable()->constrained('product_variants')->nullOnDelete();
            $table->string('variant_sku')->nullable();
            $table->string('variant_label')->nullable();
            $table->string('type')->index();
            $table->integer('quantity_change');
            $table->unsignedInteger('stock_before');
            $table->unsignedInteger('stock_after');
            $table->text('reason')->nullable();
            $table->foreignId('order_id')->nullable()->constrained('orders')->nullOnDelete();
            $table->string('order_number')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->nullable();

            $table->index(['product_id', 'created_at']);
            $table->index(['product_variant_id', 'created_at']);
            $table->index(['type', 'created_at']);
        });

        $this->backfillOpeningBalances();
    }

    public function down(): void
    {
        // Hanya tabel ledger yang dihapus; data produk, varian, dan stok tidak tersentuh.
        Schema::dropIfExists('stock_movements');
    }

    /**
     * Saldo awal per bucket operasional: produk tanpa varian memakai stok utama,
     * produk ber-varian memakai stok masing-masing varian (stok utama produk ber-varian
     * bukan bucket operasional checkout sehingga tidak dibuatkan catatan).
     * Stok bernilai nol dilewati karena tidak ada saldo yang perlu dicatat.
     */
    private function backfillOpeningBalances(): void
    {
        $now = now();
        $rows = [];

        $products = DB::table('products')->orderBy('id')->get();

        foreach ($products as $product) {
            $variants = DB::table('product_variants')
                ->where('product_id', $product->id)
                ->orderBy('id')
                ->get();

            if ($variants->isEmpty()) {
                if ((int) $product->stock > 0) {
                    $rows[] = $this->openingRow($product, null, (int) $product->stock, $now);
                }

                continue;
            }

            foreach ($variants as $variant) {
                if ((int) $variant->stock > 0) {
                    $rows[] = $this->openingRow($product, $variant, (int) $variant->stock, $now);
                }
            }
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            DB::table('stock_movements')->insert($chunk);
        }
    }

    private function openingRow(object $product, ?object $variant, int $stock, $now): array
    {
        $variantLabel = $variant
            ? collect([
                $variant->size ? 'Ukuran '.$variant->size : null,
                $variant->color ? 'Warna '.$variant->color : null,
            ])->filter()->implode(' · ')
            : null;

        return [
            'product_id' => $product->id,
            'product_name' => $product->name,
            'product_sku' => $product->sku,
            'product_variant_id' => $variant?->id,
            'variant_sku' => $variant?->sku,
            'variant_label' => $variantLabel !== '' ? $variantLabel : null,
            'type' => 'opening_balance',
            'quantity_change' => $stock,
            'stock_before' => 0,
            'stock_after' => $stock,
            'reason' => 'Saldo awal saat ledger pergerakan stok diaktifkan.',
            'order_id' => null,
            'order_number' => null,
            'user_id' => null,
            'created_at' => $now,
        ];
    }
};
