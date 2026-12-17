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
        Schema::table('polls', function (Blueprint $table) {
            $table->boolean('allows_write_in')->default(false)->after('options');
        });

        Schema::table('poll_votes', function (Blueprint $table) {
            $table->unsignedTinyInteger('choice')->nullable()->change();
            $table->string('answer', 60)->nullable()->after('choice');
            $table->string('counts_as', 60)->nullable()->after('answer');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('poll_votes', function (Blueprint $table) {
            $table->dropColumn(['answer', 'counts_as']);
        });

        Schema::table('polls', function (Blueprint $table) {
            $table->dropColumn('allows_write_in');
        });
    }
};
