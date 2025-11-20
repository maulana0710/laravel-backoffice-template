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
    Schema::create('visit_trackers', function (Blueprint $table) {
      $table->id();
      $table->string('event', 255)->nullable();
      $table->text('ip_address')->nullable();
      $table->string('platform', 255)->nullable();
      $table->string('category', 255)->nullable();
      $table->string('event_id', 255)->nullable();
      $table->text('user_agent')->nullable();
      $table->text('url')->nullable();
      $table->string('content_name', 255)->nullable();
      $table->string('content_category', 255)->nullable();
      $table->string('chat_id', 255)->nullable();
      $table->string('utm_source', 255)->nullable();
      $table->string('value', 255)->nullable();
      $table->text('orderno')->nullable();
      $table->string('email', 255)->nullable();
      $table->string('first_interaction', 255)->nullable();
      $table->string('conversation_id', 255)->nullable();
      $table->string('phone', 255)->nullable();
      $table->string('clid', 500)->nullable();
      $table->string('fbc', 500)->nullable();
      $table->string('fbp', 500)->nullable();
      // $table->enum('type', ['Lead'])->nullable();
      $table->timestamps();
    });
  }

  /**
   * Reverse the migrations.
   */
  public function down(): void
  {
    Schema::dropIfExists('visit_trackers');
  }
};
