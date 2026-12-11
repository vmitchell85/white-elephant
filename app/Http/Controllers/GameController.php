<?php

namespace App\Http\Controllers;

use App\Models\Game;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The homepage: guests type a join code, and hosts start a new game.
 */
class GameController extends Controller
{
    public function home(): View
    {
        return view('home');
    }

    /**
     * Send a guest who typed a join code to that game's join page.
     */
    public function find(Request $request): RedirectResponse
    {
        $code = strtoupper(preg_replace('/\s+/', '', (string) $request->input('code')));
        $game = Game::where('code', $code)->first();

        if (! $game) {
            return back()->withInput()->withErrors(['code' => "There's no game with that code. Check with your host and try again."]);
        }

        return redirect()->route('join', $game);
    }

    /**
     * Start a game and sign this browser in as its host.
     */
    public function store(Request $request): RedirectResponse
    {
        $game = Game::host($request->validate(['name' => ['required', 'string', 'max:80']])['name']);

        return redirect($game->hostUrl())->with('status', "Your game is ready! Guests join with code {$game->code}. Use Copy host link at the top and bookmark it: it's how you get back in from another device.");
    }
}
