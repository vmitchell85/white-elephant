<?php

namespace App\Http\Middleware;

use App\Models\Game;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fills in the current game's code for every `route()` link on a game's pages,
 * so `route('host.open')` points at this game without passing it each time.
 */
class UseGameInUrls
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Game $game */
        $game = $request->route('game');
        URL::defaults(['game' => $game->code]);

        return $next($request);
    }
}
