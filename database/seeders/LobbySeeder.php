<?php

namespace Database\Seeders;

use App\Models\Game;
use Illuminate\Database\Seeder;

/**
 * Starts a new game and fills its lobby: 25 players with drawn numbers, not
 * started yet, and prints its join code and host link. Run with
 * `php artisan db:seed --class=LobbySeeder`.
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
        $game = Game::host('White Elephant');
        foreach (self::NAMES as $name) {
            $game->addPlayer($name);
        }

        $game->drawNumbers();

        $this->command?->info("Game {$game->code}. Host link: {$game->hostUrl()}");
    }
}
