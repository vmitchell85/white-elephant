<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Give every game a join code and a secret host key. Games from before
     * this change are dropped instead of upgraded.
     */
    public function up(): void
    {
        DB::table('game_actions')->delete();
        DB::table('gifts')->delete();
        DB::table('players')->delete();
        DB::table('games')->delete();

        Schema::table('games', function (Blueprint $table) {
            $table->string('code', 8)->unique()->after('id');
            $table->string('host_key', 40)->after('code');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropUnique(['code']);
            $table->dropColumn(['code', 'host_key']);
        });
    }
};
