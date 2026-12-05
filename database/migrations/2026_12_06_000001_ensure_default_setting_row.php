<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Memastikan baris pengaturan ada sejak migrasi, sehingga aplikasi tidak perlu membuatnya
 * secara lazy saat request pertama (yang bisa membuat dua baris bila dua request bersamaan).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('settings')->count() === 0) {
            DB::table('settings')->insert([
                'dealer_name' => 'Dealer Saya',
                'order_number_format' => 'ORD{0000}',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Sengaja kosong: baris pengaturan berisi data milik pengguna, jangan dihapus saat rollback.
    }
};
