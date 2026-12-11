<?php

namespace App\Http\Middleware;

use App\Models\Game;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only lets through browsers that opened this game's host link. Opening the
 * link (`?key=`) remembers the game in the session and drops the key from
 * the address bar.
 */
class EnsureHost
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Game $game */
        $game = $request->route('game');
        $key = $request->query('key');

        if (is_string($key) && hash_equals($game->host_key, $key)) {
            $request->session()->regenerate();
            $request->session()->push('hosted_games', $game->id);
            $request->session()->reflash();

            return redirect($request->url());
        }

        abort_unless(in_array($game->id, $request->session()->get('hosted_games', []), true), 403, "Open this game's host link to run it.");

        return $next($request);
    }
}
