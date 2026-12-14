<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->string('code')->nullable()->unique()->after('name');
        });

        // Backfill kode unik dari nama metode yang sudah ada.
        $usedCodes = [];

        DB::table('shipping_methods')
            ->orderBy('id')
            ->select(['id', 'name'])
            ->chunkById(500, function ($rows) use (&$usedCodes) {
                foreach ($rows as $row) {
                    $base = Str::slug($row->name) ?: 'shipping-'.$row->id;
                    $code = $base;
                    $suffix = 2;

                    while (in_array($code, $usedCodes, true)) {
                        $code = $base.'-'.$suffix;
                        $suffix++;
                    }

                    $usedCodes[] = $code;

                    DB::table('shipping_methods')
                        ->where('id', $row->id)
                        ->update(['code' => $code]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('shipping_methods', function (Blueprint $table) {
            $table->dropColumn('code');
        });
    }
};
