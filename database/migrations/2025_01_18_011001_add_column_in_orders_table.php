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
        Schema::table('orders', function (Blueprint $table) {
            //
            $table->string('changes')->nullable()->default(null)->after('total_payment');
            $table->string('qty')->nullable()->default(null)->after('grand_total');
            $table->text('address')->nullable()->default(null)->after('customer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('changes');
            $table->dropColumn('qty');
            $table->dropColumn('address');
        });
    }
};
