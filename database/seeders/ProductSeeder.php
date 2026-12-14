<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Database\Seeder;

class ProductSeeder extends Seeder
{
    public function run(): void
    {
        // [nama, slug, sku, kategori slug, harga, stok, unggulan, deskripsi]
        $products = [
            ['Kaos MERSO Signature', 'kaos-merso-signature', 'MRS-APR-001', 'apparel', 89000, 50, true, 'Kaos katun nyaman dengan desain signature MERSO.'],
            ['Hoodie Navy MERSO', 'hoodie-navy-merso', 'MRS-APR-002', 'apparel', 185000, 25, true, 'Hoodie navy hangat dengan bordir logo MERSO.'],
            ['Jaket Varsity Al-Ma’soem', 'jaket-varsity-al-masoem', 'MRS-APR-003', 'apparel', 275000, 12, false, 'Jaket varsity edisi khusus Al-Ma’soem Bandung.'],
            ['Kaos Olahraga MERSO', 'kaos-olahraga-merso', 'MRS-APR-004', 'apparel', 75000, 40, false, 'Kaos olahraga ringan untuk kegiatan siswa.'],

            ['Totebag Kanvas Al-Ma’soem', 'totebag-kanvas-al-masoem', 'MRS-TAS-001', 'tas-totebag', 65000, 60, true, 'Totebag kanvas kuat untuk buku dan perlengkapan harian.'],
            ['Tas Serut MERSO', 'tas-serut-merso', 'MRS-TAS-002', 'tas-totebag', 45000, 45, false, 'Tas serut praktis untuk olahraga dan kegiatan sekolah.'],
            ['Pouch Serbaguna MERSO', 'pouch-serbaguna-merso', 'MRS-TAS-003', 'tas-totebag', 35000, 0, false, 'Pouch kecil untuk alat tulis dan barang pribadi.'],

            ['Tumbler MERSO 600ml', 'tumbler-merso-600ml', 'MRS-TUM-001', 'tumbler-mug', 79000, 70, true, 'Tumbler 600ml tahan panas dan dingin dengan desain MERSO.'],
            ['Mug Keramik Bandung', 'mug-keramik-bandung', 'MRS-TUM-002', 'tumbler-mug', 45000, 35, false, 'Mug keramik dengan ilustrasi khas Bandung.'],
            ['Botol Minum MERSO 1L', 'botol-minum-merso-1l', 'MRS-TUM-003', 'tumbler-mug', 55000, 30, false, 'Botol minum 1 liter untuk menemani aktivitas harian.'],

            ['Topi Baseball MERSO', 'topi-baseball-merso', 'MRS-AKS-001', 'aksesoris', 55000, 28, false, 'Topi baseball adjustable dengan bordir MERSO.'],
            ['Gantungan Kunci MERSO', 'gantungan-kunci-merso', 'MRS-AKS-002', 'aksesoris', 15000, 120, false, 'Gantungan kunci akrilik dengan logo MERSO.'],
            ['Pin Enamel Al-Ma’soem', 'pin-enamel-al-masoem', 'MRS-AKS-003', 'aksesoris', 20000, 80, false, 'Pin enamel kecil untuk tas, jaket, atau topi.'],

            ['Paket Souvenir Bandung', 'paket-souvenir-bandung', 'MRS-SOU-001', 'souvenir', 99000, 20, true, 'Paket souvenir pilihan khas Bandung dalam kemasan menarik.'],
            ['Kipas Tangan Bandung', 'kipas-tangan-bandung', 'MRS-SOU-002', 'souvenir', 18000, 55, false, 'Kipas tangan dengan ilustrasi Bandung.'],
            ['Mika Souvenir Mini', 'mika-souvenir-mini', 'MRS-SOU-003', 'souvenir', 25000, 65, false, 'Souvenir mini dalam kemasan mika untuk kenang-kenangan.'],

            ['Notebook Spiral A5', 'notebook-spiral-a5', 'MRS-STA-001', 'stationery', 35000, 90, false, 'Notebook spiral A5 dengan sampul desain MERSO.'],
            ['Stiker Pack MERSO', 'stiker-pack-merso', 'MRS-STA-002', 'stationery', 12000, 150, false, 'Paket stiker waterproof dengan beragam desain MERSO.'],
            ['Pulpen Gel MERSO', 'pulpen-gel-merso', 'MRS-STA-003', 'stationery', 8000, 200, false, 'Pulpen gel tinta biru dengan grip yang nyaman.'],
        ];

        foreach ($products as [$name, $slug, $sku, $categorySlug, $price, $stock, $isFeatured, $description]) {
            $category = Category::where('slug', $categorySlug)->firstOrFail();

            Product::updateOrCreate(
                ['sku' => $sku],
                [
                    'category_id' => $category->id,
                    'name' => $name,
                    'slug' => $slug,
                    'sku' => $sku,
                    'description' => $description.' Produk resmi MERSO Merchandise & Souvenir Al-Ma’soem Bandung.',
                    'price' => $price,
                    'stock' => $stock,
                    'image' => null,
                    'is_active' => true,
                    'is_featured' => $isFeatured,
                ],
            );
        }
    }
}
