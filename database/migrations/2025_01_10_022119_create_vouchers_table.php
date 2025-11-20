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
        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->nullable();
            $table->string('kode')->unique()->length(50);
            $table->foreignId('product')->nullable();
            $table->foreign('product')->references('id')->on('products');
            $table->foreignId('customer')->nullable();
            $table->foreign('customer')->references('id')->on('customers');
            $table->double('disc')->default('0');
            $table->double('bill')->default('0');
            $table->enum('disc_tipe', array('percentage', 'nominal'))->default('nominal');
            $table->enum('bill_tipe', array('percentage', 'nominal'))->default('nominal');
            $table->foreignId('input_id');
            $table->foreign('input_id')->references('id')->on('users');
            $table->enum('usable', array('once', 'repeatly'))->default('once');
            $table->integer('fl_used')->default('0');
            $table->dateTime('used_at')->nullable();
            $table->date('started_at');
            $table->date('expired_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('vouchers');
    }
};
