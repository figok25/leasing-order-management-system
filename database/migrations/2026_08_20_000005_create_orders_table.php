<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->date('order_date');
            $table->foreignId('sales_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('customer_id')->constrained('customers')->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained('vehicles')->cascadeOnDelete();
            $table->foreignId('target_leasing_id')->nullable()->constrained('leasings')->nullOnDelete();
            $table->decimal('price', 15, 2);
            $table->decimal('down_payment', 15, 2);
            $table->unsignedTinyInteger('tenor'); // dalam bulan
            $table->decimal('installment_estimate', 15, 2)->nullable();
            $table->enum('status', [
                'draft',
                'incomplete_documents',
                'ready_to_submit',
                'submitted',
                'survey',
                'pending',
                'approved',
                'rejected',
                'cancelled',
            ])->default('draft');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
