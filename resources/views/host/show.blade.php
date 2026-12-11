@extends('layouts.app')

@section('title', "Host: {$game->name}")

@php
    use App\Models\Game;
    $input = 'rounded-md border border-pine-600 bg-pine-950 px-3 py-1.5 text-cream placeholder:text-sage/60 focus:border-gold-400 focus:outline-none';
    $primary = 'rounded-md bg-cranberry-500 px-4 py-1.5 font-semibold text-white hover:bg-cranberry-400 disabled:opacity-40';
    // Game-show accents: ink-outlined cards on the sunburst, the join code ticket, and chunky buttons for moving the game along.
    $chunky = 'rounded-xl border-3 border-pine-950 px-4 py-1.5 font-display text-lg tracking-wide shadow-[0_4px_0_var(--color-pine-950)] active:translate-y-0.5 active:shadow-[0_2px_0_var(--color-pine-950)]';
    $gold = 'bg-gold-400 text-pine-950 hover:bg-gold-300';
    $red = 'bg-cranberry-500 text-snow hover:bg-cranberry-400';
    $turnCard = 'rounded-2xl border-3 border-pine-950 p-4 shadow-pop-sm';
    $turnLabel = 'text-xs font-black uppercase tracking-widest';
    $turnName = 'font-display text-5xl leading-tight text-shadow-[3px_3px_0_var(--color-pine-950)] text-stroke-3';
    $panel = 'rounded-2xl border-3 border-pine-950 bg-pine-900 shadow-pop-sm';
    $chip = 'rounded-md bg-pine-800 px-2.5 py-1 text-sm hover:bg-pine-700';
    $section = 'mb-1.5 mt-5 flex items-baseline justify-between text-xs font-semibold uppercase tracking-wide text-sage';
    $row = 'flex min-h-8 items-center gap-2 border-b border-pine-800 px-2 py-1 text-sm';
    $poll = $game->poll;
    $upNext = $waiting->reject(fn ($player) => $player->id === $current?->id);
@endphp

@section('content')
<div class="flex min-h-screen flex-col bg-stage bg-fixed text-cream lg:h-screen">
    {{-- Top bar: the event, how guests join, display toggles, and undo. --}}
    <header class="flex flex-wrap items-center gap-2 border-b-3 border-pine-950 bg-pine-900 px-4 py-2">
        <form method="POST" action="{{ route('host.rename') }}" class="flex min-w-0 items-center gap-1">
            @csrf
            <input name="name" value="{{ $game->name }}" class="w-56 min-w-0 rounded-md border border-transparent bg-transparent px-2 py-1 font-display text-xl hover:border-pine-600 focus:border-gold-400 focus:outline-none" aria-label="Event name">
            <button class="rounded px-1.5 py-0.5 text-xs text-sage hover:bg-pine-700 hover:text-cream">Rename</button>
        </form>
        <span class="rounded bg-pine-700 px-2 py-0.5 text-xs uppercase tracking-wide text-sage" data-testid="status">{{ str_replace('_', ' ', $game->status) }}</span>
        <span class="ml-2 -rotate-2 rounded-lg border-3 border-pine-950 bg-cream py-0.5 pl-2.5 pr-2 font-display text-2xl tracking-[0.2em] text-pine-950 shadow-[3px_3px_0_var(--color-cranberry-500)]" data-testid="code" title="Join code">{{ $game->code }}</span>
        <a href="{{ route('join') }}" target="_blank" class="text-sm text-sage underline decoration-pine-600 hover:text-cream">{{ preg_replace('#^https?://#', '', route('join')) }}</a>
        <button type="button" class="{{ $chip }}" data-host-link="{{ $game->hostUrl() }}" onclick="navigator.clipboard.writeText(this.dataset.hostLink); this.textContent = 'Copied host link'" title="Anyone with this link can run the game">Copy host link</button>

        <div class="ml-auto flex flex-wrap items-center gap-2">
            <div class="flex items-center gap-1">
                <form method="POST" action="{{ route('host.numbers') }}">
                    @csrf
                    <input type="hidden" name="show" value="{{ $game->show_numbers ? 0 : 1 }}">
                    @include('host._switch', ['on' => ! $game->show_numbers, 'label' => 'Hide order'])
                </form>
                @include('host._help', ['id' => 'hide-order-tip', 'label' => 'What does Hide order do?', 'text' => "Hides everyone's turn number on the TV and on guests' phones, so nobody can tell how soon their turn is coming. You still see the numbers here."])
            </div>
            <div class="flex items-center gap-1">
                <form method="POST" action="{{ route('host.word-cloud') }}">
                    @csrf
                    <input type="hidden" name="show" value="{{ $game->show_word_cloud ? 0 : 1 }}">
                    @include('host._switch', ['on' => $game->show_word_cloud, 'label' => 'TV word cloud'])
                </form>
                @include('host._help', ['id' => 'word-cloud-tip', 'label' => 'What does TV word cloud do?', 'text' => 'Fills the whole TV with the names of the gifts still in play. The more times a gift has been stolen, the bigger its name. Turn it off to bring back the gifts and turn order.'])
            </div>
            <a href="{{ route('display') }}" target="_blank" class="{{ $chip }}">TV display ↗</a>
            <form method="POST" action="{{ route('host.undo') }}">
                @csrf
                <button class="{{ $chunky }} {{ $gold }} px-3 py-0.5 text-base">↶ Undo</button>
            </form>
            <form method="POST" action="{{ route('host.reset') }}" onsubmit="return confirm('Reset the whole game? This removes every player, gift, and the action log, and it can\'t be undone.')">
                @csrf
                <button class="rounded-md px-2.5 py-1 text-sm text-cranberry-400 hover:bg-cranberry-500/15">Reset</button>
            </form>
        </div>
    </header>

    @if (session('status'))
        <div class="border-b border-gold-500/30 bg-gold-400/15 px-4 py-2 text-sm text-gold-300">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="border-b border-cranberry-500/40 bg-cranberry-500/20 px-4 py-2 text-sm text-cream" role="alert">{{ $errors->first() }}</div>
    @endif

    {{-- Laptop: this turn and the turn order on the left, gifts on the right. Phone: turn, gifts, then players. --}}
    <div class="grid min-h-0 flex-1 grid-cols-1 gap-5 p-4 lg:grid-cols-[minmax(22rem,30rem)_1fr] lg:grid-rows-[auto_1fr]">
        <section class="lg:col-start-1 lg:row-start-1">
            @if ($game->status === Game::SETUP)
                <div class="{{ $turnCard }} bg-cream text-pine-950">
                <h2 class="font-display text-2xl">Getting ready</h2>
                <p class="mt-1 text-sm font-medium">Add players here or have guests scan the QR code. Draw numbers when everyone is in, adjust any numbers by hand, then start.</p>
                <div class="mt-3 flex flex-wrap gap-2">
                    <form method="POST" action="{{ route('host.draw') }}">@csrf<button class="{{ $chunky }} {{ $red }}">🎲 {{ $game->numbersDrawn() ? 'Redraw' : 'Draw' }} random numbers</button></form>
                    <form method="POST" action="{{ route('host.start') }}">@csrf<button class="{{ $chunky }} {{ $gold }}">▶ Start the game</button></form>
                </div>
                @if ($game->numbersDrawn())
                    <p class="mt-2 text-xs font-medium">People who join from now on take the next number.</p>
                @endif
                </div>
            @elseif ($game->status === Game::PLAYING && $current)
                <div class="{{ $turnCard }} bg-cranberry-500 text-snow">
                <div class="{{ $turnLabel }}">Now up</div>
                <div class="{{ $turnName }}" data-testid="current">{{ $current->label() }}</div>
                @if ($game->steal_chain)
                    <div class="mt-2 rounded-lg border-2 border-pine-950 bg-gold-400 px-3 py-2 text-sm font-semibold text-pine-950">
                        Steal in progress: {{ collect($game->steal_chain)->map(fn ($s) => "{$s['thief']} stole the {$s['gift']} from {$s['victim']}")->implode(' → ') }}
                    </div>
                @endif
                @if ($wrapped > 0)
                    <form method="POST" action="{{ route('host.open') }}" class="mt-3 flex gap-2">
                        @csrf
                        <input name="gift_name" required maxlength="80" placeholder="What's in the gift?" class="min-w-0 flex-1 rounded-xl border-3 border-pine-950 bg-snow px-3 py-2 font-medium text-pine-950 placeholder:text-pine-950/40 focus:outline-none focus:ring-3 focus:ring-gold-400" aria-label="Gift name">
                        <button class="{{ $chunky }} {{ $gold }} whitespace-nowrap">🎁 Opened it</button>
                    </form>
                    <p class="mt-2.5 text-xs font-medium">{{ $wrapped }} wrapped {{ Str::plural('gift', $wrapped) }} left, or steal one from the list.</p>
                @endif
                </div>
            @elseif ($game->status === Game::FINAL_SWAP)
                <div class="{{ $turnCard }} bg-cranberry-500 text-snow">
                <div class="{{ $turnLabel }}">Final swap</div>
                <div class="{{ $turnName }}">{{ $firstPlayer->label() }}</div>
                <p class="mt-1 text-sm">They hold the <b>{{ $firstPlayer->gift?->name }}</b>. They can swap with any unlocked gift, or keep it.</p>
                <form method="POST" action="{{ route('host.final-swap') }}" class="mt-3">@csrf<button class="{{ $chunky }} {{ $gold }}">Keep their gift and finish</button></form>
                </div>
            @elseif ($game->status === Game::FINISHED)
                <div class="{{ $turnCard }} bg-cream text-pine-950">
                <div class="font-display text-3xl">🎉 Game over</div>
                <p class="mt-1 text-sm font-medium">Undo if the last move was a mistake.</p>
                </div>
            @endif

        </section>

        {{-- Right: the question, every gift, then the action log. The padding keeps the cards' shadows inside the scroll area. --}}
        <section class="min-h-0 space-y-5 overflow-y-auto pb-1.5 pr-1.5 lg:col-start-2 lg:row-span-2 lg:row-start-1" data-scroll="gifts">
            @php($open = $gifts->reject->isLocked())
            @php($locked = $gifts->filter->isLocked())
            <div class="{{ $panel }} px-4 py-3" data-testid="host-poll">
                @if ($poll)
                    @php($results = $poll->results())
                    @php($answered = array_sum(array_column($results, 'votes')))
                    <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                        <span class="text-xs font-semibold uppercase tracking-wide text-gold-300">Question</span>
                        <span class="min-w-0 flex-1 font-semibold">{{ $poll->question }}</span>
                        <span class="text-xs text-sage">{{ $answered }} of {{ $players->whereNotNull('guest_token')->count() }} phones answered</span>
                        <form method="POST" action="{{ route('host.poll.display') }}">
                            @csrf
                            <input type="hidden" name="show" value="{{ $poll->show_on_display ? 0 : 1 }}">
                            @include('host._switch', ['on' => $poll->show_on_display, 'label' => 'Show results on TV'])
                        </form>
                        <form method="POST" action="{{ route('host.poll.destroy') }}">@csrf @method('DELETE')<button class="rounded px-2 py-1 text-sm text-cranberry-400 hover:bg-cranberry-500/15">Remove</button></form>
                    </div>
                    <ul class="mt-2 grid gap-1">
                        @foreach ($results as $result)
                            <li class="grid grid-cols-[minmax(6rem,14rem)_1fr_3.5rem] items-center gap-3 text-sm">
                                <span class="truncate">{{ $result['label'] }}</span>
                                <span class="h-2.5 overflow-hidden rounded-full bg-pine-800"><span class="block h-full rounded-full bg-gold-400 transition-all" style="width: {{ $answered ? round($result['votes'] / $answered * 100) : 0 }}%"></span></span>
                                <span class="text-right tabular-nums text-sage">{{ $result['votes'] }}{{ $answered ? ' · '.round($result['votes'] / $answered * 100).'%' : '' }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
                <details class="group" @if ($errors->has('question') || $errors->has('options')) open @endif>
                    <summary class="cursor-pointer list-none text-sm text-sage hover:text-cream {{ $poll ? 'mt-2' : '' }}">
                        <span class="group-open:hidden">{{ $poll ? '+ Ask a different question' : '+ Ask guests a question' }}</span><span class="hidden group-open:inline">− Cancel</span>
                    </summary>
                    <form method="POST" action="{{ route('host.poll.store') }}" class="mt-2 grid gap-2 sm:grid-cols-[1fr_14rem_auto] sm:items-start">
                        @csrf
                        <input name="question" value="{{ old('question') }}" required maxlength="120" placeholder="Should we show everyone's numbers?" class="{{ $input }}" aria-label="Question">
                        <textarea name="options" required rows="2" class="{{ $input }} resize-y" aria-label="Answers, one per line">{{ old('options', "Yes\nNo") }}</textarea>
                        <button class="{{ $primary }}">Ask</button>
                        <p class="text-xs text-sage sm:col-span-3">Answers go one per line, up to 6. Guests answer on their phones; results stay off the TV until you show them.@if ($poll) Asking replaces the current question.@endif</p>
                    </form>
                </details>
            </div>

            <div class="{{ $panel }} p-4">
            <h2 class="flex items-baseline gap-3 font-display text-2xl">
                Gifts
                <span class="font-sans text-sm font-normal text-sage">{{ $gifts->count() }} opened · {{ $wrapped }} wrapped · {{ $locked->count() }} locked</span>
            </h2>
            @if ($gifts->isEmpty())
                <p class="mt-2 text-sm text-sage">No gifts opened yet.</p>
            @else
                <table class="mt-2 w-full text-sm">
                    <thead class="text-left text-xs uppercase tracking-wide text-sage">
                        <tr class="border-b border-pine-700">
                            <th class="py-1.5 pl-2 font-semibold">Gift</th>
                            <th class="hidden py-1.5 font-semibold sm:table-cell">Held by</th>
                            <th class="py-1.5 font-semibold" title="Steals out of {{ Game::MAX_STEALS }}">Steals</th>
                            <th class="py-1.5"><span class="sr-only">Actions</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($open->concat($locked) as $gift)
                            <tr class="border-b border-pine-800 hover:bg-pine-800 {{ $gift->isLocked() ? 'text-sage' : '' }}" data-testid="gift-{{ $gift->id }}">
                                <td class="w-full max-w-0 py-1 pl-2">
                                    <div class="flex items-center gap-1">
                                        <span class="truncate font-semibold {{ $gift->isLocked() ? '' : 'text-cream' }}">{{ $gift->name }}</span>
                                        @include('host._rename', ['id' => "gift-name-{$gift->id}", 'action' => route('host.gifts.rename', $gift), 'label' => 'Gift name', 'value' => $gift->name, 'max' => 80])
                                    </div>
                                    <div class="truncate text-xs text-sage sm:hidden">{{ $gift->holder->label() }}</div>
                                </td>
                                <td class="hidden max-w-48 truncate py-1 pr-6 sm:table-cell">{{ $gift->holder->label() }}</td>
                                <td class="whitespace-nowrap py-1 pr-4 tracking-widest {{ $gift->steal_count ? 'text-gold-400' : 'text-pine-600' }}" title="{{ $gift->steal_count }} of {{ Game::MAX_STEALS }} steals">{{ str_repeat('●', min($gift->steal_count, Game::MAX_STEALS)) }}{{ str_repeat('○', max(0, Game::MAX_STEALS - $gift->steal_count)) }}</td>
                                <td class="whitespace-nowrap py-1 pr-2 text-right">
                                    @if ($gift->isLocked())
                                        <span class="text-xs">🔒 Locked</span>
                                    @elseif ($game->status === Game::PLAYING && $gift->id === $game->blocked_gift_id)
                                        <span class="text-xs text-sage">No steal-back</span>
                                    @elseif ($game->status === Game::PLAYING && $current)
                                        <form method="POST" action="{{ route('host.steal', $gift) }}">@csrf<button class="rounded-md px-2.5 py-0.5 text-xs font-semibold text-gold-300 ring-1 ring-gold-400/60 hover:bg-gold-400 hover:text-pine-950">Steal for {{ $current->name }}</button></form>
                                    @elseif ($game->status === Game::FINAL_SWAP && $gift->holder_id !== $firstPlayer->id)
                                        <form method="POST" action="{{ route('host.final-swap') }}">@csrf<input type="hidden" name="gift_id" value="{{ $gift->id }}"><button class="rounded-md px-2.5 py-0.5 text-xs font-semibold text-gold-300 ring-1 ring-gold-400/60 hover:bg-gold-400 hover:text-pine-950">Swap</button></form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
            </div>

            <div class="{{ $panel }} p-4">
            <h2 class="font-display text-2xl">Action log</h2>
            <ol class="mt-2 space-y-0.5 text-sm">
                @forelse ($actions as $action)
                    <li class="px-2 {{ $action->undone_at ? 'text-pine-600 line-through' : 'text-sage' }}">{{ $action->description }}</li>
                @empty
                    <li class="px-2 text-sage">Nothing yet.</li>
                @endforelse
            </ol>
            </div>
        </section>

        {{-- Turn order: adding players, who's up next, and who holds what. --}}
        <section class="{{ $panel }} min-h-0 overflow-y-auto px-4 pb-4 lg:col-start-1 lg:row-start-2 lg:max-h-full lg:self-start" data-scroll="turns">
            @if ($game->acceptsPlayers())
                <form method="POST" action="{{ route('host.players.store') }}" class="mt-3 flex gap-2">
                    @csrf
                    <input name="name" required maxlength="40" placeholder="Add a player by name" class="{{ $input }} min-w-0 flex-1" aria-label="Player name">
                    <button class="rounded-md bg-pine-700 px-3 py-1.5 text-sm font-semibold hover:bg-pine-600">Add</button>
                    @if ($game->numbersDrawn())
                        <button name="random_spot" value="1" class="rounded-md bg-pine-700 px-3 py-1.5 text-sm hover:bg-pine-600" title="Put them at a random spot among the players who haven't gone yet">🎲 Random spot</button>
                    @endif
                </form>
            @endif

            @if ($game->status === Game::SETUP)
                <h3 class="{{ $section }}"><span>Players</span><span>{{ $players->count() }}</span></h3>
                <ul>
                    @foreach ($players as $player)
                        <li class="{{ $row }}" data-testid="player-{{ $player->id }}">
                            @if ($player->number)
                                <form method="POST" action="{{ route('host.players.number', $player) }}" class="flex items-center">
                                    @csrf @method('PATCH')
                                    <span class="text-sage">#</span>
                                    <input name="number" type="number" min="1" value="{{ $player->number }}" onchange="this.form.requestSubmit()" class="w-12 rounded border border-transparent bg-transparent px-0.5 tabular-nums hover:border-pine-600 focus:border-gold-400 focus:outline-none" aria-label="Number for {{ $player->name }}">
                                </form>
                            @else
                                <span class="w-14 text-sage">—</span>
                            @endif
                            <span class="min-w-0 flex-1 truncate">{{ $player->name }}</span>
                            @if ($player->guest_token)<span title="Joined from their phone">📱</span>@endif
                            @include('host._rename', ['id' => "rename-{$player->id}", 'action' => route('host.players.rename', $player), 'label' => 'Player name', 'value' => $player->name, 'max' => 40])
                            <form method="POST" action="{{ route('host.players.destroy', $player) }}">@csrf @method('DELETE')<button class="rounded px-1.5 text-cranberry-400 hover:bg-cranberry-500/15" aria-label="Remove {{ $player->name }}">✕</button></form>
                        </li>
                    @endforeach
                </ul>
            @else
                <h3 class="{{ $section }}"><span>Up next</span><span>{{ $upNext->count() }}</span></h3>
                <ol>
                    @forelse ($upNext as $player)
                        <li class="{{ $row }} {{ $loop->first ? 'bg-pine-800' : '' }}" data-testid="player-{{ $player->id }}">
                            <span class="w-10 shrink-0 tabular-nums text-sage">#{{ $player->number }}</span>
                            <span class="min-w-0 flex-1 truncate {{ $loop->first ? 'font-semibold' : '' }}">{{ $player->name }}</span>
                            @if ($player->guest_token)<span title="Joined from their phone">📱</span>@endif
                            @include('host._rename', ['id' => "rename-{$player->id}", 'action' => route('host.players.rename', $player), 'label' => 'Player name', 'value' => $player->name, 'max' => 40])
                        </li>
                    @empty
                        <li class="px-2 py-1 text-sm text-sage">Nobody left to go.</li>
                    @endforelse
                </ol>

                @php($done = $players->filter->gift)
                <h3 class="{{ $section }}"><span>Holding a gift</span><span>{{ $done->count() }}</span></h3>
                <ul>
                    @foreach ($done as $player)
                        <li class="{{ $row }}" data-testid="player-{{ $player->id }}">
                            <span class="w-10 shrink-0 tabular-nums text-sage">#{{ $player->number }}</span>
                            <span class="w-28 shrink-0 truncate">{{ $player->name }}</span>
                            <span class="min-w-0 flex-1 truncate text-sage">{{ $player->gift->name }}</span>
                            @include('host._rename', ['id' => "rename-{$player->id}", 'action' => route('host.players.rename', $player), 'label' => 'Player name', 'value' => $player->name, 'max' => 40])
                        </li>
                    @endforeach
                </ul>
            @endif
        </section>

    </div>
</div>
@endsection

@push('scripts')
{{-- Keep the panel fresh when guests join from their phones, unless the host is typing, and keep each column's scroll position across reloads. --}}
<script type="module">
    const columns = () => document.querySelectorAll('[data-scroll]');
    columns().forEach((column) => column.scrollTop = Number(sessionStorage.getItem(`host-scroll-${column.dataset.scroll}`) ?? 0));
    addEventListener('beforeunload', () => columns().forEach((column) => sessionStorage.setItem(`host-scroll-${column.dataset.scroll}`, column.scrollTop)));

    window.onGameUpdated(@json($game->broadcastChannel()), () => {
        const typing = document.activeElement?.matches('input') && document.activeElement.value !== document.activeElement.defaultValue;
        if (!typing && !document.querySelector('dialog[open]')) location.reload();
    });
</script>
@endpush
