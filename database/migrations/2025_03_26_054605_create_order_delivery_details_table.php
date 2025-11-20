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
        Schema::create('order_delivery_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barcode')->constrained('order_heads');
            $table->foreignId('product_package')->constrained('product_packages');
            $table->text('custom_request')->nullable();
            $table->date('delivery_date');
            $table->foreignId('branch_id')->constrained('branches');
            $table->string('production_code');
            $table->foreign('production_code')->references('production_code')->on('order_delivery_heads');
            $table->foreignId('customer')->constrained('customers');
            $table->foreignId('address_id')->constrained('customer_addresses');
            $table->text('address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_delivery_details');
    }
};
