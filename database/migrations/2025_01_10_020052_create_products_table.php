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
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->nullable();
            $table->string('name');
            $table->double('potongan')->default('0');
            $table->text('description')->nullable();
            $table->text('catatan')->nullable();
            $table->string('image')->nullable();
            $table->string('price')->nullable();
            $table->enum('fl_active', array('1', '0'))->default('1');
            $table->foreignId('product_category')->default('1')->nullable();      
            $table->foreign('product_category')->references('id')->on('product_categories');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
