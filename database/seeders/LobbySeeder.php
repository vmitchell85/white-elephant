<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Wipes the game and fills the lobby: 25 players with drawn numbers, not
 * started yet. Run with `php artisan db:seed --class=LobbySeeder`.
 */
class LobbySeeder extends Seeder
{
    public const NAMES = [
        'Pat', 'Lee', 'Jo', 'Sam', 'Chris', 'Sarah', 'Dana', 'Alex', 'Morgan', 'Grandma Jo',
        'Mike', 'Riley', 'Taylor', 'Jordan', 'Casey', 'Uncle Ray', 'Avery', 'Quinn', 'Jamie', 'Drew',
        'Robin', 'Frankie', 'Kim', 'Aunt Linda', 'Toby',
    ];

    public function run(): void
    {
        DB::transaction(function () {
            DB::table('game_actions')->delete();
            DB::table('gifts')->delete();
            DB::table('players')->delete();
            DB::table('games')->delete();
        });

        $game = Game::current();
        foreach (self::NAMES as $name) {
            $game->addPlayer($name);
        }

        $game->drawNumbers();
    }
}
