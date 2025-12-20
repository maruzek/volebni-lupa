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
        Schema::table('districts', function (Blueprint $table) {
            $table->string('city_district_code', 10)->nullable()->after('municipality_name'); // kod_mco
            $table->string('city_district_name')->nullable()->after('city_district_code');    // naz_mco
        });

        // Add index for city district queries
        Schema::table('districts', function (Blueprint $table) {
            $table->index('city_district_code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->dropIndex(['city_district_code']);
            $table->dropColumn(['city_district_code', 'city_district_name']);
        });
    }
};
