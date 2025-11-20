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
        Schema::create('delivery_methods', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->nullable();
            $table->string('name');
            $table->text('description')->nullable();
            $table->enum('payment_type', ['paid', 'free', 'conditional']); 
            $table->integer('payment_threshold')->nullable(); 
            $table->decimal('price', 10, 2)->nullable(); 
            $table->boolean('is_dynamic_price')->default(false); 
            $table->string('api_provider')->nullable();
            $table->enum('delivery_type', ['sameday', 'instant', 'pickup', 'private_courier']); 
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('delivery_methods');
    }
};
