<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();

            // Location hierarchy (denormalized from GeoJSON)
            $table->string('region_code', 10);       // KOD_KRAJ
            $table->string('region_name');           // NAZ_KRAJ
            $table->string('county_code', 10);       // KOD_OKRES
            $table->string('county_name');           // NAZ_OKRES
            $table->string('municipality_code', 10); // KOD_OBEC
            $table->string('municipality_name');     // NAZ_OBEC
            $table->string('district_code', 20);     // KOD_OKRSEK

            // PostGIS geometry - using Magellan
            $table->magellanGeometry('geometry', srid: 4326);

            $table->timestamps();

            // Constraints
            $table->unique(['election_id', 'district_code']);

            // Indexes for common queries
            $table->index('election_id');
            $table->index('municipality_code');
            $table->index('region_code');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('districts');
    }
};
