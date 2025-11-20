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
        Schema::table('order_heads', function (Blueprint $table) {
            $table->dropForeign(['parent']); 
            $table->dropColumn('parent');
            $table->foreignId('order_head_id')->nullable();
            $table->foreign('order_head_id')->references('id')->on('order_heads');
            $table->foreign('orderno')->references('orderno')->on('orders');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_heads', function (Blueprint $table) {
            //
        });
    }
};
