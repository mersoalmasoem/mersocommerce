<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->string('type')->nullable()->index()->after('code');
            $table->string('bank_name')->nullable()->after('account_name');
            $table->string('qris_image')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->string('courier_name')->nullable();
            $table->string('service_name')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
        });

        // Backfill jenis pembayaran dari kode metode bawaan yang sudah ada.
        $typeByCode = [
            'transfer_bank' => 'bank_transfer',
            'qris' => 'qris',
            'cod' => 'cod',
            'e_wallet' => 'e_wallet',
        ];

        foreach ($typeByCode as $code => $type) {
            DB::table('payment_methods')
                ->where('code', $code)
                ->whereNull('type')
                ->update(['type' => $type]);
        }
    }

    public function down(): void
    {
        Schema::table('payment_methods', function (Blueprint $table) {
            $table->dropColumn(['type', 'bank_name', 'qris_image', 'sort_order']);
        });

        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->dropColumn(['courier_name', 'service_name', 'sort_order']);
        });
    }
};
