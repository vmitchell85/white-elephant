<?php

use App\Models\Game;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('games:host-links', function () {
    $this->table(['Code', 'Name', 'Status', 'Host link'], Game::orderBy('id')->get()->map(fn (Game $game): array => [
        $game->code, $game->name, $game->status, $game->hostUrl(),
    ]));
})->purpose("List every game's join code and host link, for hosts who lost theirs");
