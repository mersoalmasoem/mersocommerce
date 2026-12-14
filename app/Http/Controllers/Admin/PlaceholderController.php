<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\View\View;

/**
 * Halaman placeholder area admin yang belum dibangun.
 * Produk, kategori, dan pesanan sudah memiliki controller masing-masing.
 */
class PlaceholderController extends Controller
{
    public function reports(): View
    {
        return view('admin.placeholder', [
            'title' => 'Laporan & Statistik',
            'description' => 'Area laporan penjualan dan statistik untuk Admin Laporan.',
            'nextStep' => 'Modul laporan dan statistik lengkap akan dibangun pada tahap berikutnya. Fondasi hak akses role pada area ini sudah aktif.',
        ]);
    }
}
