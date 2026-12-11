<?php

namespace Database\Seeders;

use App\Models\Game;
use App\Models\Gift;
use Illuminate\Database\Seeder;

/**
 * Starts a new 25-player game and plays it about halfway: 13 gifts opened,
 * several steals, one gift locked, and a steal chain in progress. Every move
 * goes through the game rules, so the action log and undo work as in a real
 * game. Run with `php artisan db:seed --class=HalfwaySeeder`.
 */
class HalfwaySeeder extends Seeder
{
    public const GIFTS = [
        'Heated blanket', 'Bluetooth speaker', 'Scratch-off lotto pack', 'Fancy hot sauce set',
        'Lego Millennium Falcon', 'Yeti mug', 'Ugly sweater', 'Board game night kit', 'Coffee sampler',
        'Bath bomb set', 'Air fryer', 'Movie theater gift card', 'Fuzzy socks', 'Jerky of the month',
        'Desk plant', 'Pizza stone', 'Phone tripod', 'Candle trio', 'Cozy slippers', 'Puzzle (1000 pieces)',
        'Wine tumbler', 'Mini projector', 'Hot cocoa bombs', 'Cookbook', 'Mystery box',
    ];

    public function run(): void
    {
        $this->call(LobbySeeder::class);

        $game = Game::latest('id')->first();
        $game->start();

        $gifts = self::GIFTS;
        $turn = 0;

        while ($game->gifts()->count() < 12) {
            $turn++;
            $target = $this->mostStolenStealable($game);

            if ($turn % 3 === 0 && $target) {
                $game->steal($target);
            } else {
                $game->open(array_shift($gifts));
            }
        }

        // Finish on a steal chain: two steals in a row, so the TV shows the banner.
        $game->open(array_shift($gifts));
        $game->steal($this->mostStolenStealable($game));
        $game->steal($this->mostStolenStealable($game));
    }

    /**
     * Stealing the most-stolen gift first makes one gift lock early.
     */
    protected function mostStolenStealable(Game $game): ?Gift
    {
        return $game->gifts()->orderByDesc('steal_count')->orderBy('id')->get()
            ->first(fn (Gift $gift) => $game->canSteal($gift));
    }
}
