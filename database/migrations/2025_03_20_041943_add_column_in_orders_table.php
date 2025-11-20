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
        Schema::table('orders', function (Blueprint $table) {
            $table->enum('order_type', array('pre_order', 'ready_stock'))->default('pre_order');
            $table->date('delivery_date')->nullable();
            $table->foreignId('delivery_method')->nullable();
            $table->foreign('delivery_method')->references('id')->on('delivery_methods');
            $table->double('delivery_price')->before('grandtotal');
            $table->enum('is_address_separate', array('1', '0'))->default('0');

        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            //
        });
    }
};
