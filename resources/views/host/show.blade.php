@extends('layouts.app')

@section('title', "Host: {$game->name}")

@php
    use App\Models\Game;
    $input = 'rounded-lg border border-white/20 bg-white/10 px-3 py-2 focus:border-red-500 focus:outline-none';
    $button = 'rounded-lg bg-red-700 px-4 py-2 font-semibold hover:bg-red-600 disabled:opacity-40';
    $ghost = 'rounded-lg border border-white/20 px-3 py-1.5 text-sm hover:bg-white/10';
@endphp

@section('content')
<main class="mx-auto max-w-6xl space-y-6 p-4 sm:p-6">
    <header class="flex flex-wrap items-center gap-3">
        <form method="POST" action="{{ route('host.rename') }}" class="flex flex-1 items-center gap-2">
            @csrf
            <input name="name" value="{{ $game->name }}" class="{{ $input }} min-w-0 flex-1 text-xl font-bold" aria-label="Event name">
            <button class="{{ $ghost }}">Rename</button>
        </form>
        <span class="rounded-full bg-white/10 px-3 py-1 text-sm uppercase tracking-wide" data-testid="status">{{ str_replace('_', ' ', $game->status) }}</span>
        <a href="{{ route('display') }}" target="_blank" class="{{ $ghost }}">TV display ↗</a>
        @php($vote = $game->numberVote())
        <span class="rounded-full bg-white/10 px-3 py-1 text-sm" title="Guests' answers to: Should we show everyone's numbers during the game?" data-testid="number-vote">Show numbers? Show {{ $vote['yes'] }} · Secret {{ $vote['no'] }}</span>
        <form method="POST" action="{{ route('host.numbers') }}">
            @csrf
            <input type="hidden" name="show" value="{{ $game->show_numbers ? 0 : 1 }}">
            <button class="{{ $ghost }} {{ $game->show_numbers ? '' : 'border-yellow-400 bg-yellow-400/20 text-yellow-200' }}" aria-pressed="{{ $game->show_numbers ? 'false' : 'true' }}">Numbers on TV & phones: {{ $game->show_numbers ? 'Shown' : 'Hidden' }}</button>
        </form>
        <form method="POST" action="{{ route('host.word-cloud') }}">
            @csrf
            <input type="hidden" name="show" value="{{ $game->show_word_cloud ? 0 : 1 }}">
            <button class="{{ $ghost }} {{ $game->show_word_cloud ? 'border-yellow-400 bg-yellow-400/20 text-yellow-200' : '' }}" aria-pressed="{{ $game->show_word_cloud ? 'true' : 'false' }}">☁️ TV word cloud: {{ $game->show_word_cloud ? 'On' : 'Off' }}</button>
        </form>
        <form method="POST" action="{{ route('host.undo') }}">
            @csrf
            <button class="rounded-lg bg-yellow-400 px-4 py-2 font-bold text-stone-900 hover:bg-yellow-300">↶ Undo last action</button>
        </form>
        <form method="POST" action="{{ route('host.reset') }}" onsubmit="return confirm('Reset the whole game? This removes every player, gift, and the action log, and it can\'t be undone.')">
            @csrf
            <button class="rounded-lg border border-red-400 px-3 py-1.5 text-sm text-red-300 hover:bg-red-500/20">⟲ Reset game</button>
        </form>
    </header>

    @if (session('status'))
        <div class="rounded-lg bg-yellow-400/20 px-4 py-2 text-yellow-100">{{ session('status') }}</div>
    @endif
    @if ($errors->any())
        <div class="rounded-lg bg-red-500/30 px-4 py-2 text-red-100" role="alert">{{ $errors->first() }}</div>
    @endif

    <section class="flex flex-wrap items-center gap-x-6 gap-y-3 rounded-2xl bg-black/30 px-5 py-4">
        <div>
            <span class="text-sm text-stone-400">Join code</span>
            <span class="ml-1 font-mono text-2xl font-extrabold tracking-widest text-yellow-200" data-testid="code">{{ $game->code }}</span>
        </div>
        <div class="text-sm text-stone-300">Guests go to <a href="{{ route('join') }}" target="_blank" class="underline">{{ preg_replace('#^https?://#', '', route('join')) }}</a></div>
        <label class="flex min-w-0 flex-1 basis-80 flex-wrap items-center gap-2 text-sm sm:flex-nowrap">
            <span class="basis-full text-stone-400 sm:basis-auto sm:shrink-0">Host link, keep it private:</span>
            <input readonly value="{{ $game->hostUrl() }}" onclick="this.select()" class="{{ $input }} min-w-0 flex-1 font-mono text-xs">
            <button type="button" class="{{ $ghost }}" onclick="navigator.clipboard.writeText(this.previousElementSibling.value); this.textContent = 'Copied'">Copy</button>
        </label>
    </section>

    <div class="grid gap-6 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-6">
            {{-- Turn panel --}}
            @if ($game->status === Game::SETUP)
                <section class="rounded-2xl bg-black/30 p-5">
                    <h2 class="text-lg font-bold">Getting ready</h2>
                    <p class="mt-1 text-stone-300">Add players here or have guests scan the QR code. Draw numbers when everyone is in, adjust any numbers by hand, then start.</p>
                    <div class="mt-4 flex flex-wrap gap-3">
                        <form method="POST" action="{{ route('host.draw') }}">@csrf<button class="{{ $button }}">🎲 {{ $game->numbersDrawn() ? 'Redraw' : 'Draw' }} random numbers</button></form>
                        <form method="POST" action="{{ route('host.start') }}">@csrf<button class="{{ $button }}">▶ Start the game</button></form>
                    </div>
                    @if ($game->numbersDrawn())
                        <p class="mt-3 text-sm text-stone-400">People who join from now on take the next number.</p>
                    @endif
                </section>
            @elseif ($game->status === Game::PLAYING && $current)
                <section class="space-y-4 rounded-2xl bg-red-700 p-5">
                    <div>
                        <div class="text-sm uppercase opacity-80">Now up</div>
                        <div class="text-4xl font-extrabold" data-testid="current">{{ $current->label() }}</div>
                    </div>
                    @if ($game->steal_chain)
                        <div class="rounded-lg bg-yellow-400 px-3 py-2 font-semibold text-stone-900">
                            Steal in progress: {{ collect($game->steal_chain)->map(fn ($s) => "{$s['thief']} stole the {$s['gift']} from {$s['victim']}")->implode(' → ') }}
                        </div>
                    @endif
                    @if ($wrapped > 0)
                        <form method="POST" action="{{ route('host.open') }}" class="flex flex-wrap gap-2">
                            @csrf
                            <input name="gift_name" required maxlength="80" placeholder="What's in the gift?" class="{{ $input }} min-w-0 flex-1 bg-white/20 placeholder:text-white/60" aria-label="Gift name">
                            <button class="rounded-lg bg-white px-4 py-2 font-bold text-red-800 hover:bg-stone-100">🎁 Opened it</button>
                        </form>
                        <p class="text-sm opacity-80">{{ $wrapped }} wrapped {{ Str::plural('gift', $wrapped) }} left. Or steal one below.</p>
                    @endif
                </section>
            @elseif ($game->status === Game::FINAL_SWAP)
                <section class="space-y-3 rounded-2xl bg-red-700 p-5">
                    <div class="text-sm uppercase opacity-80">Final swap</div>
                    <div class="text-3xl font-extrabold">{{ $firstPlayer->label() }}</div>
                    <p>They hold the <b>{{ $firstPlayer->gift?->name }}</b>. They can swap with any unlocked gift below, or keep it.</p>
                    <form method="POST" action="{{ route('host.final-swap') }}">@csrf<button class="rounded-lg bg-white px-4 py-2 font-bold text-red-800">Keep their gift and finish</button></form>
                </section>
            @elseif ($game->status === Game::FINISHED)
                <section class="rounded-2xl bg-black/30 p-5 text-xl font-bold">🎉 Game over. Undo if the last move was a mistake.</section>
            @endif

            {{-- Gifts --}}
            <section class="rounded-2xl bg-black/30 p-5">
                <h2 class="mb-3 text-lg font-bold">Gifts <span class="font-normal text-stone-400">({{ $gifts->count() }} opened, {{ $wrapped }} wrapped)</span></h2>
                @if ($gifts->reject->isLocked()->isEmpty())
                    <p class="text-stone-400">{{ $gifts->isEmpty() ? 'No gifts opened yet.' : 'Every opened gift is locked.' }}</p>
                @endif
                <ul class="divide-y divide-white/10">
                    @foreach ($gifts->reject->isLocked() as $gift)
                        <li class="flex flex-wrap items-center gap-3 py-2" data-testid="gift-{{ $gift->id }}">
                            <button type="button" class="{{ $ghost }}" onclick="document.getElementById('gift-name-{{ $gift->id }}').showModal()" aria-label="Edit {{ $gift->name }}">Edit</button>
                            <dialog id="gift-name-{{ $gift->id }}" class="m-auto w-full max-w-sm rounded-2xl bg-stone-900 p-6 text-stone-100 backdrop:bg-black/70">
                                <form method="POST" action="{{ route('host.gifts.rename', $gift) }}" class="space-y-4">
                                    @csrf @method('PATCH')
                                    <label class="block">
                                        <span class="text-sm text-stone-300">Gift name</span>
                                        <input name="name" value="{{ $gift->name }}" required maxlength="80" class="{{ $input }} mt-1 w-full" autofocus>
                                    </label>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="{{ $ghost }}" onclick="this.closest('dialog').close()">Cancel</button>
                                        <button class="{{ $button }}">Save</button>
                                    </div>
                                </form>
                            </dialog>
                            <span class="min-w-0 flex-1 truncate font-semibold">{{ $gift->name }}</span>
                            <span class="w-32 truncate text-stone-300">{{ $gift->holder->label() }}</span>
                            <span class="tracking-widest" title="{{ $gift->steal_count }} of {{ Game::MAX_STEALS }} steals">{{ str_repeat('●', min($gift->steal_count, Game::MAX_STEALS)) }}{{ str_repeat('○', max(0, Game::MAX_STEALS - $gift->steal_count)) }}</span>
                            @if ($game->status === Game::PLAYING && $gift->id === $game->blocked_gift_id)
                                <span class="text-xs text-stone-400">no steal-back</span>
                            @elseif ($game->status === Game::PLAYING && $current)
                                <form method="POST" action="{{ route('host.steal', $gift) }}">@csrf<button class="{{ $ghost }} border-yellow-400 text-yellow-300">Steal for {{ $current->name }}</button></form>
                            @elseif ($game->status === Game::FINAL_SWAP && $gift->holder_id !== $firstPlayer->id)
                                <form method="POST" action="{{ route('host.final-swap') }}">@csrf<input type="hidden" name="gift_id" value="{{ $gift->id }}"><button class="{{ $ghost }} border-yellow-400 text-yellow-300">Swap</button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>

            {{-- Players --}}
            <section class="rounded-2xl bg-black/30 p-5">
                <h2 class="mb-3 text-lg font-bold">Players <span class="font-normal text-stone-400">({{ $players->count() }})</span></h2>
                @if ($game->acceptsPlayers())
                    <form method="POST" action="{{ route('host.players.store') }}" class="mb-4 flex gap-2">
                        @csrf
                        <input name="name" required maxlength="40" placeholder="Add a player by name" class="{{ $input }} min-w-0 flex-1" aria-label="Player name">
                        <button class="{{ $button }}">Add</button>
                        @if ($game->numbersDrawn())
                            <button name="random_spot" value="1" class="{{ $ghost }}" title="Put them at a random spot among the players who haven't gone yet">🎲 Random spot</button>
                        @endif
                    </form>
                @endif
                <ul class="divide-y divide-white/10">
                    @foreach ($players as $player)
                        <li class="flex flex-wrap items-center gap-2 py-2" data-testid="player-{{ $player->id }}">
                            <button type="button" class="{{ $ghost }}" onclick="document.getElementById('rename-{{ $player->id }}').showModal()" aria-label="Edit {{ $player->name }}'s name">Edit</button>
                            @if ($game->status === Game::SETUP && $player->number)
                                <form method="POST" action="{{ route('host.players.number', $player) }}" class="flex items-center gap-1">
                                    @csrf @method('PATCH')
                                    <span class="text-stone-400">#</span>
                                    <input name="number" type="number" min="1" value="{{ $player->number }}" class="{{ $input }} w-16 py-1" aria-label="Number for {{ $player->name }}">
                                    <button class="{{ $ghost }}">Set</button>
                                </form>
                            @else
                                <span class="w-12 font-bold">{{ $player->number ? "#{$player->number}" : '—' }}</span>
                            @endif
                            <span class="min-w-0 flex-1 truncate">{{ $player->name }}</span>
                            <dialog id="rename-{{ $player->id }}" class="m-auto w-full max-w-sm rounded-2xl bg-stone-900 p-6 text-stone-100 backdrop:bg-black/70">
                                <form method="POST" action="{{ route('host.players.rename', $player) }}" class="space-y-4">
                                    @csrf @method('PATCH')
                                    <label class="block">
                                        <span class="text-sm text-stone-300">Name for {{ $player->number ? "#{$player->number}" : 'this player' }}</span>
                                        <input name="name" value="{{ $player->name }}" required maxlength="40" class="{{ $input }} mt-1 w-full" autofocus>
                                    </label>
                                    <div class="flex justify-end gap-2">
                                        <button type="button" class="{{ $ghost }}" onclick="this.closest('dialog').close()">Cancel</button>
                                        <button class="{{ $button }}">Save</button>
                                    </div>
                                </form>
                            </dialog>
                            <span class="text-sm text-stone-400">{{ $player->guest_token ? '📱' : '' }} {{ $player->gift?->name }}</span>
                            @if ($game->status === Game::SETUP)
                                <form method="POST" action="{{ route('host.players.destroy', $player) }}">@csrf @method('DELETE')<button class="{{ $ghost }} text-red-300" aria-label="Remove {{ $player->name }}">✕</button></form>
                            @endif
                        </li>
                    @endforeach
                </ul>
            </section>
        </div>

        <aside class="space-y-6">
            @if ($gifts->contains->isLocked())
                <section class="rounded-2xl bg-black/30 p-5" data-testid="locked-gifts">
                    <h2 class="mb-2 font-bold">🔒 Locked <span class="font-normal text-stone-400">({{ $gifts->filter->isLocked()->count() }})</span></h2>
                    <ul class="divide-y divide-white/10 text-sm">
                        @foreach ($gifts->filter->isLocked() as $gift)
                            <li class="flex items-center gap-2 py-2" data-testid="gift-{{ $gift->id }}">
                                <button type="button" class="{{ $ghost }}" onclick="document.getElementById('gift-name-{{ $gift->id }}').showModal()" aria-label="Edit {{ $gift->name }}">Edit</button>
                                <dialog id="gift-name-{{ $gift->id }}" class="m-auto w-full max-w-sm rounded-2xl bg-stone-900 p-6 text-stone-100 backdrop:bg-black/70">
                                    <form method="POST" action="{{ route('host.gifts.rename', $gift) }}" class="space-y-4">
                                        @csrf @method('PATCH')
                                        <label class="block">
                                            <span class="text-sm text-stone-300">Gift name</span>
                                            <input name="name" value="{{ $gift->name }}" required maxlength="80" class="{{ $input }} mt-1 w-full" autofocus>
                                        </label>
                                        <div class="flex justify-end gap-2">
                                            <button type="button" class="{{ $ghost }}" onclick="this.closest('dialog').close()">Cancel</button>
                                            <button class="{{ $button }}">Save</button>
                                        </div>
                                    </form>
                                </dialog>
                                <span class="min-w-0 flex-1 truncate font-semibold">{{ $gift->name }}</span>
                                <span class="truncate text-stone-300">{{ $gift->holder->label() }}</span>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endif
            <section class="rounded-2xl bg-black/30 p-5">
                <h2 class="mb-2 font-bold">Action log</h2>
                <ol class="space-y-1 text-sm">
                    @forelse ($actions as $action)
                        <li class="{{ $action->undone_at ? 'text-stone-500 line-through' : '' }}">{{ $action->description }}</li>
                    @empty
                        <li class="text-stone-400">Nothing yet.</li>
                    @endforelse
                </ol>
            </section>
        </aside>
    </div>
</main>
@endsection

@push('scripts')
{{-- Keep the panel fresh when guests join from their phones, unless the host is typing. --}}
<script type="module">
    window.onGameUpdated(@json($game->broadcastChannel()), () => {
        const typing = document.activeElement?.matches('input') && document.activeElement.value !== document.activeElement.defaultValue;
        if (!typing && !document.querySelector('dialog[open]')) location.reload();
    });
</script>
@endpush
