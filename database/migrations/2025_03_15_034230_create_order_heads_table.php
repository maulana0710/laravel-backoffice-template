<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
  /**
   * Run the migrations.
   */
  public function up(): void {
    Schema::create('order_heads', function (Blueprint $table) {
      $table->id();
      $table->foreignId('parent')->constrained('orders')->onDelete('cascade');
      $table->string('orderno')->unique()->nullable();
      $table->enum('status', array('challenge', 'settlement', 'success', 'pending', 'deny', 'expire', 'cancel'))->default('pending');
      $table->foreignId('branch')->nullable();
      $table->foreign('branch')->references('id')->on('branches');
      $table->foreignId('customer')->nullable();
      $table->foreignId('address_id')->constrained('customer_addresses');
      $table->text('address')->nullable();
      $table->foreignId('product_package')->constrained('product_packages');
      $table->foreign('customer')->references('id')->on('customers');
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
  public function down(): void {
    Schema::dropIfExists('order_heads');
  }
};
