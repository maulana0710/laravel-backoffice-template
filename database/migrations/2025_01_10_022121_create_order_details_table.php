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
        Schema::create('order_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product')->nullable();
            $table->foreign('product')->references('id')->on('products');
            $table->foreignId('branch')->nullable();
            $table->foreign('branch')->references('id')->on('branches');
            $table->integer('qty')->unsigned()->default('0');
            $table->string('price')->default('0');
            $table->foreignId('order')->nullable();
            $table->foreign('order')->references('id')->on('orders');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
