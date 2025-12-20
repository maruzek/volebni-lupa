<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Totals per district (from PST1 data)
        Schema::create('district_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('registered_voters');  // ZAPSANI
            $table->unsignedInteger('envelopes_issued');   // VYDANE
            $table->unsignedInteger('envelopes_returned'); // ODEVZDANE
            $table->unsignedInteger('valid_votes');        // PLATNE
            $table->timestamps();

            $table->unique('district_id');
        });

        // Party votes per district (from PST2 data)
        Schema::create('party_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('district_id')->constrained()->cascadeOnDelete();
            $table->foreignId('election_party_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('votes'); // HLASY
            $table->timestamps();

            $table->unique(['district_id', 'election_party_id']);
            $table->index('district_id');
            $table->index('election_party_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('party_results');
        Schema::dropIfExists('district_results');
    }
};
