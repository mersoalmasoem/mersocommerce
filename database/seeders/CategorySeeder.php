<?php

namespace Database\Seeders;

use App\Models\Category;
use Illuminate\Database\Seeder;

class CategorySeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            ['name' => 'Apparel', 'slug' => 'apparel', 'description' => 'Kaos, hoodie, dan jaket resmi MERSO.'],
            ['name' => 'Tas & Totebag', 'slug' => 'tas-totebag', 'description' => 'Totebag kanvas dan tas serut untuk aktivitas harian.'],
            ['name' => 'Tumbler & Mug', 'slug' => 'tumbler-mug', 'description' => 'Tumbler dan mug untuk menemani belajar dan bekerja.'],
            ['name' => 'Aksesoris', 'slug' => 'aksesoris', 'description' => 'Topi, gantungan kunci, dan pin enamel.'],
            ['name' => 'Souvenir', 'slug' => 'souvenir', 'description' => 'Paket souvenir dan oleh-oleh khas Bandung.'],
            ['name' => 'Stationery', 'slug' => 'stationery', 'description' => 'Notebook, stiker, dan alat tulis untuk siswa.'],
        ];

        foreach ($categories as $category) {
            Category::updateOrCreate(
                ['slug' => $category['slug']],
                [...$category, 'image' => null, 'is_active' => true],
            );
        }
    }
}
