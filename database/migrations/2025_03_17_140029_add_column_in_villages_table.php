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
        Schema::table('villages', function (Blueprint $table) {
            $table->string('postcode')->nullable()->after('name');
            $table->integer('droppoint_id')->nullable()->after('updated_at');
            $table->dropForeign(['village']); // Drop foreign key constraint first
            $table->dropColumn('village'); // Then drop the column
            $table->foreignId('district')->nullable()->after('updated_at');
            $table->foreign('district')->references('id')->on('districts')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('villages', function (Blueprint $table) {
            //
        });
    }
};
