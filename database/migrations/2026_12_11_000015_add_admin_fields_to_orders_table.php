<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->timestamp('payment_verified_at')->nullable()->after('payment_status');
            $table->foreignId('payment_verified_by')->nullable()->after('payment_verified_at')
                ->constrained('users')->nullOnDelete();
            $table->text('payment_rejection_reason')->nullable()->after('payment_verified_by');
            $table->string('courier_name')->nullable()->after('order_status');
            $table->string('tracking_number')->nullable()->after('courier_name');
            $table->timestamp('shipped_at')->nullable()->after('tracking_number');
            $table->timestamp('cancelled_at')->nullable()->after('shipped_at');
            $table->text('cancellation_reason')->nullable()->after('cancelled_at');
            $table->timestamp('stock_restored_at')->nullable()->after('cancellation_reason');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['payment_verified_by']);
            $table->dropColumn([
                'payment_verified_at',
                'payment_verified_by',
                'payment_rejection_reason',
                'courier_name',
                'tracking_number',
                'shipped_at',
                'cancelled_at',
                'cancellation_reason',
                'stock_restored_at',
            ]);
        });
    }
};
