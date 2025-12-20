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
        // Global party registry - parties that exist across elections
        // Uses VSTRANA (or NSTRANA for coalition members) as the stable identifier
        Schema::create('parties', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('registry_number')->unique(); // VSTRANA - stable across elections
            $table->string('name');
            $table->string('abbreviation')->nullable();
            $table->string('color', 7)->default('#808080');
            $table->timestamps();
        });

        // Election-specific party/coalition entries
        Schema::create('election_parties', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('election_number'); // KSTRANA - election-specific
            $table->string('name'); // NAZEVCELK or NAZEV_STRK
            $table->string('abbreviation')->nullable(); // ZKRATKAK8
            $table->boolean('is_coalition')->default(false);
            $table->unsignedSmallInteger('member_count')->default(1); // POCSTRVKO
            $table->timestamps();

            $table->unique(['election_id', 'election_number']);
            $table->index('election_id');
        });

        // Links election entries to global parties
        // For standalone parties: 1 election_party → 1 party
        // For coalitions: 1 election_party → multiple parties
        Schema::create('election_coalition_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('election_party_id')->constrained()->cascadeOnDelete();
            $table->foreignId('party_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['election_party_id', 'party_id']);
            $table->index('election_party_id');
            $table->index('party_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('election_coalition_members');
        Schema::dropIfExists('election_parties');
        Schema::dropIfExists('parties');
    }
};
