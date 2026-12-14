<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Akun dengan role admin lama menjadi super_admin; data akun lainnya tidak berubah.
        DB::table('users')
            ->whereIn('role', ['admin_produk', 'admin_pesanan', 'admin_laporan'])
            ->update(['role' => 'super_admin']);

        // Nilai role tak dikenal (di luar super_admin/customer) dinormalisasi menjadi customer (fail-closed).
        DB::table('users')
            ->whereNotIn('role', ['super_admin', 'customer'])
            ->update(['role' => 'customer']);
    }

    public function down(): void
    {
        // Sengaja no-op: konversi bersifat irreversibel karena informasi role lama
        // tidak lagi tersimpan setelah dimigrasikan menjadi super_admin/customer.
    }
};
