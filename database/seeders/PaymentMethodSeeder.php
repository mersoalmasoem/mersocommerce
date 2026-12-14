<?php

namespace Database\Seeders;

use App\Models\PaymentMethod;
use Illuminate\Database\Seeder;

class PaymentMethodSeeder extends Seeder
{
    public function run(): void
    {
        $methods = [
            [
                'name' => 'Transfer Bank Manual',
                'code' => 'transfer_bank',
                'description' => 'Pembayaran via transfer bank manual mengikuti instruksi admin.',
                'account_number' => null,
                'account_name' => null,
                'instructions' => 'BELUM DIKONFIGURASI: nomor rekening dan nama pemilik rekening belum diatur admin. Setelah pesanan dibuat, pembayaran diselesaikan secara manual mengikuti instruksi admin — jangan transfer sebelum memperoleh nomor rekening resmi dari MERSO.',
                'is_active' => true,
            ],
            [
                'name' => 'QRIS',
                'code' => 'qris',
                'description' => 'Pembayaran QRIS statis mengikuti instruksi admin.',
                'account_number' => null,
                'account_name' => null,
                'instructions' => 'BELUM DIKONFIGURASI: kode QRIS belum diatur admin. Setelah pesanan dibuat, pembayaran diselesaikan secara manual mengikuti instruksi admin.',
                'is_active' => true,
            ],
            [
                'name' => 'COD (Bayar di Tempat)',
                'code' => 'cod',
                'description' => 'Bayar tunai saat pesanan diterima.',
                'account_number' => null,
                'account_name' => null,
                'instructions' => 'COD saat ini BELUM DIAKTIFKAN. Metode ini tersedia hanya bila diaktifkan admin.',
                'is_active' => false,
            ],
        ];

        foreach ($methods as $method) {
            PaymentMethod::updateOrCreate(
                ['code' => $method['code']],
                $method,
            );
        }
    }
}
