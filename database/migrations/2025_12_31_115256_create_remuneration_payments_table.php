<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('remuneration_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coa_setup_id')->nullable()->constrained()->nullOnDelete();
            $table->string('serial_no');
            $table->integer('year');
            $table->string('month');
            $table->date('date');
            $table->decimal('order_qty', 16, 0);
            $table->decimal('order_amout', 16, 0);
            $table->decimal('qty_commission', 16, 0);
            $table->decimal('amount_commission', 16, 0);
            $table->decimal('total_commission', 16, 0)->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('deleted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->softDeletes();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('remuneration_payments');
    }
};
