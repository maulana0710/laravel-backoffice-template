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
            $table->enum('status_method', array('first_order', 'repeat_order', 'win_back'))->nullable()->after('status');
            $table->enum('order_method', array('sales_order', 'admin_order', 'customer_order'))->nullable()->after('status');
            $table->enum('status_finance', array('challenge', 'settlement', 'success', 'pending', 'deny', 'expire', 'cancel'))->default('pending');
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
