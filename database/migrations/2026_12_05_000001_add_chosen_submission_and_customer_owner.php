<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Leasing yang dipilih konsumen untuk akad, di antara pengajuan yang approved.
        // Sengaja berupa penanda di baris pengajuan (bukan FK dari orders) agar tidak membuat
        // relasi melingkar orders <-> leasing_submissions yang bermasalah pada cascade MySQL.
        Schema::table('leasing_submissions', function (Blueprint $table) {
            $table->boolean('is_chosen')->default(false)->after('status');
        });

        // Pembuat customer: Sales hanya boleh melihat customer yang ia buat atau yang ada di ordernya.
        Schema::table('customers', function (Blueprint $table) {
            $table->foreignId('created_by')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customers', function (Blueprint $table) {
            $table->dropForeign(['created_by']);
            $table->dropColumn('created_by');
        });

        Schema::table('leasing_submissions', fn (Blueprint $table) => $table->dropColumn('is_chosen'));
    }
};
