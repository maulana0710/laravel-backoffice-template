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
            $table->string('production_code')->nullable()->after('created_by');
            $table->foreign('production_code')->references('production_code')->on('order_delivery_heads');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('order_heads', function (Blueprint $table) {
            $table->dropColumn('production_code');
        });
    }
};
