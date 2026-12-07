<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Gift;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * The host's control panel. Every action redirects back to the panel; rule
 * violations come back as validation errors on the `game` key.
 */
class HostController extends Controller
{
    public function showLogin(): View
    {
        return view('host.login', ['configured' => filled(config('app.host_password'))]);
    }

    public function login(Request $request): RedirectResponse
    {
        $password = (string) config('app.host_password');
        $given = (string) $request->input('password');

        if ($password === '' || ! hash_equals($password, $given)) {
            return back()->withErrors(['password' => 'That password is not right.']);
        }

        $request->session()->regenerate();
        $request->session()->put('is_host', true);

        return redirect()->route('host');
    }

    public function show(): View
    {
        $game = Game::current();

        return view('host.show', [
            'game' => $game,
            'current' => $game->currentPlayer(),
            'firstPlayer' => $game->firstPlayer(),
            'players' => $game->players()->with('gift')->orderByRaw('number is null, number')->orderBy('id')->get(),
            'gifts' => $game->gifts()->with(['holder', 'openedBy'])->orderBy('id')->get(),
            'actions' => $game->actions()->latest('id')->limit(30)->get(),
            'wrapped' => $game->wrappedCount(),
        ]);
    }

    public function rename(Request $request): RedirectResponse
    {
        Game::current()->rename($request->validate(['name' => ['required', 'string', 'max:80']])['name']);

        return back();
    }

    public function addPlayer(Request $request): RedirectResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:40']])['name'];
        $game = Game::current();

        if ($request->boolean('random_spot')) {
            $player = $game->insertPlayerRandomly($name);

            return back()->with('status', "{$player->name} was placed at #{$player->number}.");
        }

        $game->addPlayer($name);

        return back();
    }

    public function renamePlayer(Request $request, Player $player): RedirectResponse
    {
        Game::current()->renamePlayer($player, $request->validate(['name' => ['required', 'string', 'max:40']])['name']);

        return back();
    }

    public function setNumber(Request $request, Player $player): RedirectResponse
    {
        Game::current()->setNumber($player, (int) $request->validate(['number' => ['required', 'integer', 'min:1']])['number']);

        return back();
    }

    public function removePlayer(Player $player): RedirectResponse
    {
        Game::current()->removePlayer($player);

        return back();
    }

    public function draw(): RedirectResponse
    {
        Game::current()->drawNumbers();

        return back();
    }

    public function start(): RedirectResponse
    {
        Game::current()->start();

        return back();
    }

    public function open(Request $request): RedirectResponse
    {
        Game::current()->open($request->validate(['gift_name' => ['required', 'string', 'max:80']])['gift_name']);

        return back();
    }

    public function steal(Gift $gift): RedirectResponse
    {
        Game::current()->steal($gift);

        return back();
    }

    public function finalSwap(Request $request): RedirectResponse
    {
        $giftId = $request->validate(['gift_id' => ['nullable', 'integer', 'exists:gifts,id']])['gift_id'] ?? null;

        Game::current()->finalSwap($giftId ? Gift::findOrFail($giftId) : null);

        return back();
    }

    public function numbers(Request $request): RedirectResponse
    {
        Game::current()->showNumbers($request->boolean('show'));

        return back();
    }

    public function wordCloud(Request $request): RedirectResponse
    {
        Game::current()->showWordCloud($request->boolean('show'));

        return back();
    }

    public function renameGift(Request $request, Gift $gift): RedirectResponse
    {
        Game::current()->renameGift($gift, $request->validate(['name' => ['required', 'string', 'max:80']])['name']);

        return back();
    }

    public function reset(): RedirectResponse
    {
        Game::current()->reset();

        return back()->with('status', 'The game was reset. Everyone needs to join again.');
    }

    public function undo(): RedirectResponse
    {
        $action = Game::current()->undo();

        return back()->with('status', $action ? "Undid: {$action->description}" : 'Nothing to undo.');
    }
}
