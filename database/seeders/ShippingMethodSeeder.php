<?php

namespace Database\Seeders;

use App\Models\ShippingMethod;
use Illuminate\Database\Seeder;

class ShippingMethodSeeder extends Seeder
{
    public function run(): void
    {
        // Tarif di bawah adalah data dummy/contoh untuk pengembangan.
        // Bukan tarif kurir resmi dan dapat diubah admin nantinya melalui tabel ini.
        $methods = [
            [
                'name' => 'Ambil di Toko MERSO (Contoh)',
                'description' => 'Contoh metode pengambilan langsung di toko MERSO Bandung. Konfirmasi jadwal pengambilan dilakukan admin.',
                'cost' => 0,
                'estimated_delivery' => 'Ambil di toko (sesuai konfirmasi admin)',
                'is_active' => true,
            ],
            [
                'name' => 'Kurir Lokal Bandung (Contoh)',
                'description' => 'CONTOH tarif dummy untuk wilayah Bandung dan sekitarnya. Bukan tarif kurir resmi mana pun.',
                'cost' => 10000,
                'estimated_delivery' => '1–2 hari kerja (contoh)',
                'is_active' => true,
            ],
            [
                'name' => 'Ekspedisi Reguler (Contoh)',
                'description' => 'CONTOH tarif dummy layanan reguler. Bukan tarif kurir resmi mana pun.',
                'cost' => 25000,
                'estimated_delivery' => '2–4 hari kerja (contoh)',
                'is_active' => true,
            ],
            [
                'name' => 'Ekspedisi Ekspres (Contoh)',
                'description' => 'CONTOH tarif dummy layanan ekspres. Bukan tarif kurir resmi mana pun.',
                'cost' => 45000,
                'estimated_delivery' => '1 hari kerja (contoh)',
                'is_active' => true,
            ],
            [
                'name' => 'Kurir Lama Nonaktif (Contoh)',
                'description' => 'Contoh metode pengiriman yang sudah tidak aktif.',
                'cost' => 5000,
                'estimated_delivery' => '2–3 hari kerja (contoh)',
                'is_active' => false,
            ],
        ];

        foreach ($methods as $method) {
            ShippingMethod::updateOrCreate(
                ['name' => $method['name']],
                $method,
            );
        }
    }
}
