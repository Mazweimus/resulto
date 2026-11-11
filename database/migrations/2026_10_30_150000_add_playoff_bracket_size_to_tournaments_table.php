<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Adds playoff_bracket_size to tournaments table for groups+playoff format.
     */
    public function up(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            // Size of the playoff bracket generated from group stage (4, 8, 16, 32)
            $table->integer('playoff_bracket_size')->nullable()->after('bracket_size');
            // Whether the playoff bracket has been generated
            $table->boolean('playoff_generated')->default(false)->after('playoff_bracket_size');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('tournaments', function (Blueprint $table) {
            $table->dropColumn(['playoff_bracket_size', 'playoff_generated']);
        });
    }
};
