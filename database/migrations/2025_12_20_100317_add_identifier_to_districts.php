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
            // GeoJSON: properties.cislo (district number)
            $table->string('district_number', 20)->nullable()->after('district_code');

            // Shared key to pair GeoJSON <-> CSV: {pairing_municipality_code}-{district_number}
            $table->string('identifier', 64)->nullable()->after('district_number');

            $table->unique(['election_id', 'identifier']);
            $table->index(['election_id', 'identifier']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('districts', function (Blueprint $table) {
            $table->dropIndex(['election_id', 'identifier']);
            $table->dropUnique(['election_id', 'identifier']);
            $table->dropColumn(['identifier', 'district_number']);
        });
    }
};
