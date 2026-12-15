<?php

namespace App\Services;

use App\Models\Order;
use App\Models\Product;
use App\Models\ProductVariant;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AdminOrderService
{
    public function __construct(private readonly StockMovementService $stockMovements) {}

    /** Tandai pembayaran lunas (hanya dari pending/failed). Otomatis memajukan pesanan pending ke processing. */
    public function verifyPayment(Order $order, User $admin): Order
    {
        return DB::transaction(function () use ($order, $admin) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->payment_status, ['pending', 'failed'], true)) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Pembayaran hanya dapat diverifikasi dari status menunggu/gagal.',
                ]);
            }

            if ($locked->order_status === 'cancelled') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Pesanan yang dibatalkan tidak dapat diverifikasi pembayarannya.',
                ]);
            }

            $oldPaymentStatus = $locked->payment_status;
            $oldOrderStatus = $locked->order_status;

            $locked->update([
                'payment_status' => 'paid',
                'payment_verified_at' => now(),
                'payment_verified_by' => $admin->id,
                'payment_rejection_reason' => null,
            ]);

            $this->recordHistory($locked, 'payment', $oldPaymentStatus, 'paid', $admin, 'Pembayaran diverifikasi admin.');

            if ($locked->order_status === 'pending') {
                $locked->update(['order_status' => 'processing']);
                $this->recordHistory($locked, 'order', $oldOrderStatus, 'processing', $admin, 'Otomatis setelah pembayaran terverifikasi.');
            }

            return $locked->fresh();
        });
    }

    /** Tolak pembayaran dengan alasan wajib (hanya dari pending/failed). */
    public function rejectPayment(Order $order, User $admin, string $reason): Order
    {
        return DB::transaction(function () use ($order, $admin, $reason) {
            $locked = Order::query()->lockForUpdate()->findOrFail($order->id);

            if (! in_array($locked->payment_status, ['pending', 'failed'], true)) {
                throw ValidationException::withMessages([
                    'payment_status' => 'Hanya pembayaran yang masih menunggu/gagal yang dapat ditolak.',
                ]);
            }

            if ($locked->order_status === 'cancelled') {
                throw ValidationException::withMessages([
                    'payment_status' => 'Pesanan yang dibatalkan tidak dapat diubah status pembayarannya.',
                ]);
            }

            $oldPaymentStatus = $locked->payment_status;

            $locked->update([
                'payment_status' => 'failed',
                'payment_verified_at' => null,
                'payment_verified_by' => null,
                'payment_rejection_reason' => $reason,
            ]);

            $this->recordHistory($locked, 'payment', $oldPaymentStatus, 'failed', $admin, $reason);

            return $locked->fresh();
        });
    }

    /**
     * Ubah status pesanan mengikuti transisi valid:
     * pending -> processing (wajib lunas) / cancelled
     * processing -> shipped (wajib kurir + resi) / cancelled
     * shipped -> completed
     */
    public function updateOrderStatus(Order $order, User $admin, string $targetStatus, array $data = []): Order
    {
        return DB::transaction(function () use ($order, $admin, $targetStatus, $data) {
            $locked = Order::query()->with('items')->lockForUpdate()->findOrFail($order->id);

            if (! $locked->canTransitionOrderStatusTo($targetStatus)) {
                throw ValidationException::withMessages([
                    'order_status' => "Perubahan status dari {$locked->order_status_label} menjadi {$targetStatus} tidak valid.",
                ]);
            }

            $oldStatus = $locked->order_status;

            if ($targetStatus === 'processing' && $locked->payment_status !== 'paid') {
                throw ValidationException::withMessages([
                    'order_status' => 'Pesanan hanya dapat diproses setelah pembayaran terverifikasi lunas.',
                ]);
            }

            if ($targetStatus === 'shipped') {
                $locked->update([
                    'order_status' => 'shipped',
                    'courier_name' => $data['courier_name'],
                    'tracking_number' => $data['tracking_number'],
                    'shipped_at' => now(),
                ]);

                $this->recordHistory($locked, 'order', $oldStatus, 'shipped', $admin, "Kurir {$data['courier_name']} · Resi {$data['tracking_number']}");

                return $locked->fresh();
            }

            if ($targetStatus === 'cancelled') {
                $this->restoreStock($locked, $admin);

                $wasPaid = $locked->payment_status === 'paid';

                $locked->update([
                    'order_status' => 'cancelled',
                    'cancelled_at' => now(),
                    'cancellation_reason' => $data['reason'] ?? null,
                    'stock_restored_at' => now(),
                    'payment_status' => $wasPaid ? 'refunded' : $locked->payment_status,
                ]);

                if ($wasPaid) {
                    $this->recordHistory($locked, 'payment', 'paid', 'refunded', $admin, 'Pesanan dibatalkan setelah lunas; pengembalian dana dilakukan di luar sistem.');
                }

                $this->recordHistory($locked, 'order', $oldStatus, 'cancelled', $admin, $data['reason'] ?? null);

                return $locked->fresh();
            }

            // processing / completed
            if ($targetStatus === 'completed') {
                $locked->update(['order_status' => 'completed']);
            } else {
                $locked->update(['order_status' => $targetStatus]);
            }

            $this->recordHistory($locked, 'order', $oldStatus, $targetStatus, $admin, $data['note'] ?? null);

            return $locked->fresh();
        });
    }

    /**
     * Kembalikan stok setiap item ke produk/varian asalnya.
     * Dipanggil hanya dalam transisi ke cancelled (status terminal), sehingga restock tidak dapat terulang.
     */
    private function restoreStock(Order $order, User $admin): void
    {
        foreach ($order->items as $item) {
            if ($item->product_variant_id) {
                // Kembalikan ke bucket varian yang sama dengan penjualan.
                // Varian yang sudah tidak ada tidak dapat di-restock dan dilewati dengan aman.
                if (! ProductVariant::query()->whereKey($item->product_variant_id)->exists()) {
                    continue;
                }

                $this->stockMovements->applyToVariant(
                    $item->product_variant_id,
                    $item->quantity,
                    StockMovement::TYPE_RETURN_IN,
                    'Pengembalian stok dari pembatalan pesanan',
                    $admin,
                    $order,
                );
            } elseif ($item->product_id && Product::query()->whereKey($item->product_id)->exists()) {
                $this->stockMovements->applyToProduct(
                    $item->product_id,
                    $item->quantity,
                    StockMovement::TYPE_RETURN_IN,
                    'Pengembalian stok dari pembatalan pesanan',
                    $admin,
                    $order,
                );
            }
            // Item yang produknya sudah tidak ada tidak dapat di-restock dan dilewati dengan aman.
        }
    }

    private function recordHistory(Order $order, string $type, ?string $oldStatus, string $newStatus, User $admin, ?string $note): void
    {
        $order->statusHistories()->create([
            'status_type' => $type,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'note' => $note,
            'changed_by' => $admin->id,
        ]);
    }
}
