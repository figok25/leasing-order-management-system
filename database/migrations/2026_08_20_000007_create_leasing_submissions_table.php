<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Pengajuan Leasing — satu order bisa punya banyak baris di sini (multi leasing)
        Schema::create('leasing_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained('orders')->cascadeOnDelete();
            $table->foreignId('leasing_id')->constrained('leasings')->cascadeOnDelete();
            $table->enum('status', [
                'draft',
                'submitted',
                'survey',
                'pending',
                'approved',
                'rejected',
            ])->default('draft');
            $table->text('notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();

            $table->unique(['order_id', 'leasing_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leasing_submissions');
    }
};
