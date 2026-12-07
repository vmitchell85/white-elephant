<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Numbers start hidden; the host reveals them with the toggle.
     */
    public function up(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('show_numbers')->default(false)->change();
        });

        DB::table('games')->where('status', 'setup')->update(['show_numbers' => false]);
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->boolean('show_numbers')->default(true)->change();
        });
    }
};
