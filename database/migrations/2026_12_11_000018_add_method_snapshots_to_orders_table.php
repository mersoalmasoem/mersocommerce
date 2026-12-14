<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            // Snapshot metode pembayaran (tidak bergantung pada record metode aktif).
            $table->string('payment_method_name')->nullable();
            $table->string('payment_method_code')->nullable();
            $table->string('payment_type')->nullable();
            $table->string('bank_name')->nullable();
            $table->string('payment_account_number')->nullable();
            $table->string('payment_account_name')->nullable();
            $table->text('payment_instructions')->nullable();
            $table->string('qris_image')->nullable();

            // Snapshot metode pengiriman.
            $table->string('shipping_method_name')->nullable();
            $table->string('shipping_courier_name')->nullable();
            $table->string('shipping_service_name')->nullable();
            $table->string('shipping_estimated_delivery')->nullable();
        });

        $this->backfillSnapshots();
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'payment_method_name',
                'payment_method_code',
                'payment_type',
                'bank_name',
                'payment_account_number',
                'payment_account_name',
                'payment_instructions',
                'qris_image',
                'shipping_method_name',
                'shipping_courier_name',
                'shipping_service_name',
                'shipping_estimated_delivery',
            ]);
        });
    }

    /**
     * Isi snapshot untuk seluruh pesanan lama dari relasi metode yang masih tersedia.
     * Pesanan yang metodenya sudah hilang (FK null) dibiarkan kosong — tidak ada
     * data yang dapat dipulihkan untuk baris tersebut dan tidak ada yang dihapus.
     */
    private function backfillSnapshots(): void
    {
        $paymentMethods = DB::table('payment_methods')->get()->keyBy('id');
        $shippingMethods = DB::table('shipping_methods')->get()->keyBy('id');

        DB::table('orders')
            ->orderBy('id')
            ->chunkById(500, function ($orders) use ($paymentMethods, $shippingMethods) {
                foreach ($orders as $order) {
                    $payment = $order->payment_method_id ? $paymentMethods->get($order->payment_method_id) : null;
                    $shipping = $order->shipping_method_id ? $shippingMethods->get($order->shipping_method_id) : null;

                    if (! $payment && ! $shipping) {
                        continue;
                    }

                    DB::table('orders')
                        ->where('id', $order->id)
                        ->update([
                            'payment_method_name' => $payment?->name,
                            'payment_method_code' => $payment?->code,
                            'payment_type' => $payment?->type,
                            'bank_name' => $payment?->bank_name,
                            'payment_account_number' => $payment?->account_number,
                            'payment_account_name' => $payment?->account_name,
                            'payment_instructions' => $payment?->instructions,
                            'qris_image' => $payment?->qris_image,
                            'shipping_method_name' => $shipping?->name,
                            'shipping_courier_name' => $shipping?->courier_name,
                            'shipping_service_name' => $shipping?->service_name,
                            'shipping_estimated_delivery' => $shipping?->estimated_delivery,
                        ]);
                }
            });
    }
};
