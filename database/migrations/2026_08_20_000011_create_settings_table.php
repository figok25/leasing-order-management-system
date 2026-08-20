<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Baris tunggal (id = 1) untuk pengaturan dealer.
        Schema::create('settings', function (Blueprint $table) {
            $table->id();
            $table->string('dealer_name');
            $table->string('logo_path')->nullable();
            $table->text('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->string('order_number_format')->default('ORD{0000}'); // contoh: ORD0001
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
