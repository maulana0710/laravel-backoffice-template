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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->nullable();
            $table->string('orderno')->unique()->nullable();
            $table->enum('status', array('challenge', 'settlement', 'success', 'pending', 'deny', 'expire', 'cancel'))->default('pending');
            $table->foreignId('branch')->nullable();
            $table->foreign('branch')->references('id')->on('branches');
            $table->foreignId('customer')->nullable();
            $table->foreign('customer')->references('id')->on('customers');
            $table->string('payment_link')->nullable();
            $table->foreignId('payment_method')->nullable();
            $table->foreign('payment_method')->references('id')->on('payment_methods');
            $table->dateTime('payment_date')->nullable();
            $table->string('payment_proof')->nullable();
            $table->string('total_payment')->nullable();
            $table->string('grand_total')->nullable();
            $table->string('voucher')->nullable();
            $table->foreign('voucher')->references('kode')->on('vouchers')->onDelete('set null');;
            $table->foreignId('created_by')->nullable();
            $table->foreign('created_by')->references('id')->on('users');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
