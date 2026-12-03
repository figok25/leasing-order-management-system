<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Mencegah kehilangan data permanen lewat FK cascade.
 *
 * Sebelumnya menghapus user menghapus semua order miliknya, dan menghapus leasing
 * menghapus riwayat pengajuannya. Sekarang:
 *  - users & leasings memakai soft delete (riwayat tetap utuh),
 *  - FK ke entitas inti memakai RESTRICT, sehingga force delete yang masih
 *    punya data turunan ditolak database, bukan dihapus berantai.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->softDeletes());
        Schema::table('leasings', fn (Blueprint $table) => $table->softDeletes());

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['sales_id']);
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['vehicle_id']);

            $table->foreign('sales_id')->references('id')->on('users')->restrictOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->restrictOnDelete();
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->restrictOnDelete();
        });

        Schema::table('leasing_submissions', function (Blueprint $table) {
            $table->dropForeign(['leasing_id']);
            $table->foreign('leasing_id')->references('id')->on('leasings')->restrictOnDelete();
        });

        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('follow_ups', function (Blueprint $table) {
            $table->dropForeign(['user_id']);
            $table->foreign('user_id')->references('id')->on('users')->cascadeOnDelete();
        });

        Schema::table('leasing_submissions', function (Blueprint $table) {
            $table->dropForeign(['leasing_id']);
            $table->foreign('leasing_id')->references('id')->on('leasings')->cascadeOnDelete();
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropForeign(['sales_id']);
            $table->dropForeign(['customer_id']);
            $table->dropForeign(['vehicle_id']);

            $table->foreign('sales_id')->references('id')->on('users')->cascadeOnDelete();
            $table->foreign('customer_id')->references('id')->on('customers')->cascadeOnDelete();
            $table->foreign('vehicle_id')->references('id')->on('vehicles')->cascadeOnDelete();
        });

        Schema::table('leasings', fn (Blueprint $table) => $table->dropSoftDeletes());
        Schema::table('users', fn (Blueprint $table) => $table->dropSoftDeletes());
    }
};
