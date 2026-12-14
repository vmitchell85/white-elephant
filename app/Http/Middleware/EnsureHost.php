<?php

namespace App\Http\Middleware;

use App\Models\Game;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Only lets through browsers that opened this game's host link. Opening the
 * link (`?key=`) saves the key in a cookie scoped to this game's host pages,
 * kept as long as the game is, and drops the key from the address bar.
 *
 * The key lives in its own cookie, not the session, so an expired session or
 * another tab's response restoring an older session can't lock the host out.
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
            $request->session()->reflash();

            return redirect($request->url())
                ->withCookie(cookie('host_key', $key, Game::KEEP_DAYS * 24 * 60, "/g/{$game->code}/host"));
        }

        abort_unless(hash_equals($game->host_key, (string) $request->cookie('host_key')), 403, "Open this game's host link to run it.");

        return $next($request);
    }
}
