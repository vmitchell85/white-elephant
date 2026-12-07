<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The page guests reach from the QR code: join with a name, then follow
 * their number and how many turns are left before theirs.
 */
class GuestController extends Controller
{
    public function showJoin(Request $request): View|RedirectResponse
    {
        if ($this->guest($request)) {
            return redirect()->route('me');
        }

        return view('guest.join', ['game' => Game::current()]);
    }

    public function join(Request $request): RedirectResponse
    {
        if ($this->guest($request)) {
            return redirect()->route('me');
        }

        $input = $request->validate([
            'name' => ['required', 'string', 'max:40'],
            'wants_number' => ['nullable', 'boolean'],
        ]);
        $token = Str::random(40);

        Game::current()->addPlayer($input['name'], $token, isset($input['wants_number']) ? (bool) $input['wants_number'] : null);

        return redirect()->route('me')->withCookie(Cookie::forever('guest_token', $token));
    }

    public function me(Request $request): View|RedirectResponse
    {
        $player = $this->guest($request);

        if (! $player) {
            return redirect()->route('join');
        }

        $game = Game::current();
        $player->load('gift');

        return view('guest.me', [
            'game' => $game,
            'player' => $player,
            'turnsBefore' => $game->waitingPlayers()->search(fn (Player $waiting) => $waiting->id === $player->id),
            'gifts' => $game->gifts()->with('holder')->orderBy('id')->get(),
            'history' => $game->history(),
        ]);
    }

    protected function guest(Request $request): ?Player
    {
        $token = $request->cookie('guest_token');

        return $token ? Player::where('guest_token', $token)->first() : null;
    }
}
