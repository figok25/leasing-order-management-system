<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk kolom yang dipakai filter daftar order, laporan, dan dashboard.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->index('status');
            $table->index('order_date');
        });

        Schema::table('follow_ups', fn (Blueprint $table) => $table->index('next_follow_up_date'));
        Schema::table('leasing_submissions', fn (Blueprint $table) => $table->index('status'));
    }

    public function down(): void
    {
        Schema::table('leasing_submissions', fn (Blueprint $table) => $table->dropIndex(['status']));
        Schema::table('follow_ups', fn (Blueprint $table) => $table->dropIndex(['next_follow_up_date']));

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['order_date']);
            $table->dropIndex(['status']);
        });
    }
};
