<?php

namespace App\Http\Controllers;

use App\Models\Game;
use App\Models\Gift;
use App\Models\Player;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * The host's control panel. Every action redirects back to the panel; rule
 * violations come back as validation errors on the `game` key.
 */
class HostController extends Controller
{
    public function show(Game $game): View
    {
        return view('host.show', [
            'game' => $game,
            'current' => $game->currentPlayer(),
            'waiting' => $game->waitingPlayers(),
            'firstPlayer' => $game->firstPlayer(),
            'players' => $game->players()->with('gift')->orderByRaw('number is null, number')->orderBy('id')->get(),
            'gifts' => $game->gifts()->with(['holder', 'openedBy'])->orderBy('id')->get(),
            'actions' => $game->actions()->latest('id')->limit(30)->get(),
            'wrapped' => $game->wrappedCount(),
        ]);
    }

    public function rename(Request $request, Game $game): RedirectResponse
    {
        $game->rename($request->validate(['name' => ['required', 'string', 'max:80']])['name']);

        return back();
    }

    public function addPlayer(Request $request, Game $game): RedirectResponse
    {
        $name = $request->validate(['name' => ['required', 'string', 'max:40']])['name'];

        if ($request->boolean('random_spot')) {
            $player = $game->insertPlayerRandomly($name);

            return back()->with('status', "{$player->name} was placed at #{$player->number}.");
        }

        $game->addPlayer($name);

        return back();
    }

    public function renamePlayer(Request $request, Game $game, Player $player): RedirectResponse
    {
        $game->renamePlayer($player, $request->validate(['name' => ['required', 'string', 'max:40']])['name']);

        return back();
    }

    public function setNumber(Request $request, Game $game, Player $player): RedirectResponse
    {
        $game->setNumber($player, (int) $request->validate(['number' => ['required', 'integer', 'min:1']])['number']);

        return back();
    }

    public function removePlayer(Game $game, Player $player): RedirectResponse
    {
        $game->removePlayer($player);

        return back();
    }

    public function draw(Game $game): RedirectResponse
    {
        $game->drawNumbers();

        return back();
    }

    public function start(Game $game): RedirectResponse
    {
        $game->start();

        return back();
    }

    public function open(Request $request, Game $game): RedirectResponse
    {
        $game->open($request->validate(['gift_name' => ['required', 'string', 'max:80']])['gift_name']);

        return back();
    }

    public function steal(Game $game, Gift $gift): RedirectResponse
    {
        $game->steal($gift);

        return back();
    }

    public function finalSwap(Request $request, Game $game): RedirectResponse
    {
        $giftId = $request->validate(['gift_id' => ['nullable', 'integer']])['gift_id'] ?? null;

        $game->finalSwap($giftId ? $game->gifts()->findOrFail($giftId) : null);

        return back();
    }

    public function numbers(Request $request, Game $game): RedirectResponse
    {
        $game->showNumbers($request->boolean('show'));

        return back();
    }

    /**
     * Ask guests a question. Answers come one per line.
     */
    public function ask(Request $request, Game $game): RedirectResponse
    {
        $input = $request->validate([
            'question' => ['required', 'string', 'max:120'],
            'options' => ['required', 'string', 'max:1000'],
        ]);
        $options = collect(preg_split('/\R/', $input['options']))->map(fn (string $option): string => Str::limit(trim($option), 60, ''))->filter()->unique()->take(6)->values()->all();

        $game->ask($input['question'], $options);

        return back();
    }

    public function showPollResults(Request $request, Game $game): RedirectResponse
    {
        $game->showPollResults($request->boolean('show'));

        return back();
    }

    public function removePoll(Game $game): RedirectResponse
    {
        $game->removePoll();

        return back();
    }

    public function wordCloud(Request $request, Game $game): RedirectResponse
    {
        $game->showWordCloud($request->boolean('show'));

        return back();
    }

    public function renameGift(Request $request, Game $game, Gift $gift): RedirectResponse
    {
        $game->renameGift($gift, $request->validate(['name' => ['required', 'string', 'max:80']])['name']);

        return back();
    }

    public function reset(Game $game): RedirectResponse
    {
        $game->reset();

        return back()->with('status', 'The game was reset. Everyone needs to join again.');
    }

    public function undo(Game $game): RedirectResponse
    {
        $action = $game->undo();

        return back()->with('status', $action ? "Undid: {$action->description}" : 'Nothing to undo.');
    }
}
