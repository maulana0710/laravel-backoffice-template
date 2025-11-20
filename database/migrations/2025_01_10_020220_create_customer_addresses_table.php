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
        Schema::create('customer_addresses', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->nullable();
            $table->foreignId('customer')->nullable();        
            $table->foreign('customer')->references('id')->on('customers');
            $table->string('name');
            $table->foreignId('province')->nullable();    
            $table->foreign('province')->references('id')->on('provinces');
            $table->foreignId('city')->nullable();       
            $table->foreign('city')->references('id')->on('cities');
            $table->foreignId('district')->nullable();        
            $table->foreign('district')->references('id')->on('districts');
            $table->foreignId('village')->nullable();      
            $table->foreign('village')->references('id')->on('villages');
            $table->unsignedMediumInteger('postcode')->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('customer_addresses');
    }
};
