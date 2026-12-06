<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Daftar jenis dokumen wajib, diatur admin di halaman Pengaturan. NULL = pakai bawaan (KTP + KK);
        // array kosong = tidak ada dokumen wajib.
        Schema::table('settings', function (Blueprint $table) {
            $table->json('required_documents')->nullable()->after('order_number_format');
        });

        DB::table('settings')->update(['required_documents' => json_encode(['ktp', 'kk'])]);
    }

    public function down(): void
    {
        Schema::table('settings', fn (Blueprint $table) => $table->dropColumn('required_documents'));
    }
};
