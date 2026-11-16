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
        if (!Schema::hasColumn('players', 'gender')) {
            Schema::table('players', function (Blueprint $table) {
                $table->enum('gender', ['male', 'female'])->default('male')->after('name');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasColumn('players', 'gender')) {
            Schema::table('players', function (Blueprint $table) {
                $table->dropColumn('gender');
            });
        }
    }
};
