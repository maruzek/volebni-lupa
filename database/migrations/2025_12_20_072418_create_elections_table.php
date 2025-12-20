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
        Schema::create('elections', function (Blueprint $table) {
            $table->id();
            $table->string('type'); // municipal, presidential, regional, european, parliamentary
            $table->year('year');
            $table->date('date');
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('data_prefix'); // e.g., 'ps2025', 'kv2024' - for volby.cz URLs
            $table->timestamps();

            $table->unique(['type', 'year']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('elections');
    }
};
