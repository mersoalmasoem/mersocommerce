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
                'instructions' => <<<'TXT'
Instruksi Pembayaran Transfer Bank MERSO

1. Pilih metode pembayaran Transfer Bank saat checkout.
2. Selesaikan checkout dan pastikan pesanan berhasil dibuat.
3. Buka halaman detail pesanan untuk melihat instruksi pembayaran dari Admin MERSO.
4. Transfer sejumlah nominal yang tertera pada tagihan ke rekening resmi MERSO.
5. Pastikan nama pemilik rekening dan nomor rekening sesuai dengan informasi resmi yang ditampilkan.
6. Periksa kembali nominal transfer sebelum menyelesaikan transaksi.
7. Simpan bukti transfer sebagai bukti pembayaran.
8. Setelah melakukan pembayaran, konfirmasikan pembayaran kepada Admin MERSO untuk proses verifikasi.

**Penting:**
- Jangan melakukan transfer sebelum memperoleh nomor rekening resmi dari MERSO.
- Jangan transfer ke rekening pribadi atau rekening lain yang tidak tercantum pada instruksi resmi.
- Transfer sesuai nominal tagihan pesanan.
- Pesanan akan diproses setelah pembayaran berhasil diverifikasi oleh Admin MERSO.
- Jika mengalami kendala, hubungi Admin MERSO dengan menyertakan nomor pesanan.
TXT,
                'is_active' => true,
            ],
            [
                'name' => 'QRIS',
                'code' => 'qris',
                'description' => 'Pembayaran QRIS statis mengikuti instruksi admin.',
                'account_number' => null,
                'account_name' => null,
                'instructions' => <<<'TXT'
Instruksi Pembayaran QRIS MERSO

1. Pilih metode pembayaran QRIS saat checkout.
2. Periksa kembali nomor pesanan dan total pembayaran.
3. Setelah pesanan berhasil dibuat, buka halaman detail pesanan untuk melihat kode QRIS.
4. Buka aplikasi mobile banking atau e-wallet yang mendukung QRIS.
5. Pilih menu **Scan QRIS**, lalu pindai kode QR yang ditampilkan.
6. Pastikan nominal pembayaran sesuai dengan total tagihan pesanan.
7. Selesaikan pembayaran dan simpan bukti transaksi.
8. Setelah melakukan pembayaran, konfirmasikan pembayaran kepada Admin MERSO untuk proses verifikasi.

**Penting:**
- Bayar sesuai nominal tagihan yang tertera.
- Pastikan nama merchant dan nominal sudah benar sebelum menyelesaikan transaksi.
- Jangan melakukan pembayaran ke kode QR dari sumber yang tidak resmi.
- Pesanan akan diproses setelah pembayaran berhasil diverifikasi oleh Admin MERSO.
- Jika mengalami kendala, hubungi Admin MERSO dengan menyertakan nomor pesanan.
TXT,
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
