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
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique()->nullable();
            $table->string('name');
            $table->string('phone')->nullable()->unique();
            $table->string('email')->nullable()->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->date('dob')->nullable();
            $table->enum('gender', array('L', 'P'))->nullable();
            $table->enum('fl_active', ['1', '0'])->default('1');
            $table->string('image')->nullable();
            $table->foreignId('branch')->nullable();    
            $table->foreign('branch')->references('id')->on('branches');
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
            $table->timestamp('last_sync')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};
