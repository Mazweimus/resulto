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
        if (Schema::hasTable('game_matches')) {
            Schema::table('game_matches', function (Blueprint $table) {
                if (!Schema::hasColumn('game_matches', 'target')) {
                    $table->string('target', 50)->nullable()->after('match_number');
                }
                if (!Schema::hasColumn('game_matches', 'scheduled_time')) {
                    $table->string('scheduled_time', 50)->nullable()->after('target');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('game_matches')) {
            Schema::table('game_matches', function (Blueprint $table) {
                if (Schema::hasColumn('game_matches', 'target')) {
                    $table->dropColumn('target');
                }
                if (Schema::hasColumn('game_matches', 'scheduled_time')) {
                    $table->dropColumn('scheduled_time');
                }
            });
        }
    }
};
