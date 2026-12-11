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
    public function showJoin(Request $request, Game $game): View|RedirectResponse
    {
        if ($this->guest($request, $game)) {
            return redirect()->route('me');
        }

        return view('guest.join', ['game' => $game]);
    }

    public function join(Request $request, Game $game): RedirectResponse
    {
        if ($this->guest($request, $game)) {
            return redirect()->route('me');
        }

        $input = $request->validate([
            'name' => ['required', 'string', 'max:40'],
        ]);
        $token = Str::random(40);

        $game->addPlayer($input['name'], $token);

        return redirect()->route('me')->withCookie(Cookie::forever('guest_token', $token));
    }

    public function me(Request $request, Game $game): View|RedirectResponse
    {
        $player = $this->guest($request, $game);

        if (! $player) {
            return redirect()->route('join');
        }

        $player->load('gift');
        $waiting = $game->waitingPlayers();
        $current = $game->currentPlayer();

        return view('guest.me', [
            'game' => $game,
            'player' => $player,
            'turnsBefore' => $waiting->search(fn (Player $other) => $other->id === $player->id),
            'current' => $current,
            'upNext' => $game->status === Game::PLAYING ? $waiting->reject(fn (Player $other) => $other->id === $current?->id)->take(3) : collect(),
            'gifts' => $game->gifts()->with('holder')->orderBy('id')->get(),
            'history' => $game->history(),
            'poll' => $game->poll,
        ]);
    }

    /**
     * Answer the host's current question.
     */
    public function vote(Request $request, Game $game): RedirectResponse
    {
        $player = $this->guest($request, $game);

        if (! $player) {
            return redirect()->route('join');
        }

        $game->vote($player, (int) $request->validate(['choice' => ['required', 'integer', 'min:0']])['choice']);

        return redirect()->route('me');
    }

    protected function guest(Request $request, Game $game): ?Player
    {
        $token = $request->cookie('guest_token');

        return $token ? $game->players()->where('guest_token', $token)->first() : null;
    }
}
