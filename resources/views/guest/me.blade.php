@extends('layouts.app')

@section('title', "You're in: {$player->name}")

@section('content')
@include('partials.snow')
<main class="relative z-10 mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 p-6 text-center">
    <p class="text-stone-400">{{ $game->name }}</p>
    <h1 class="text-3xl font-extrabold">Hi {{ $player->name }}!</h1>

    <div class="rounded-2xl bg-red-700 p-6">
        @if (! $game->show_numbers)
            <div class="text-3xl font-extrabold">You're in! 🎁</div>
            <div class="mt-1 opacity-80">Keep this page open.</div>
        @elseif ($player->number)
            <div class="text-sm uppercase tracking-wide opacity-80">Your number</div>
            <div class="text-7xl font-extrabold" data-testid="number">#{{ $player->number }}</div>
        @else
            <div class="text-lg font-semibold">Your number is drawn when the host starts. Keep this page open.</div>
        @endif
    </div>

    <div class="rounded-2xl bg-[#0b1a13] p-6 text-xl" data-testid="turns">
        @if ($player->gift)
            You have the <b>{{ $player->gift->name }}</b>.
            @if ($player->gift->isLocked()) It's locked, so it's yours to keep! @endif
        @elseif ($game->status === \App\Models\Game::FINISHED)
            The game is over.
        @elseif (! $game->show_numbers && $game->status === \App\Models\Game::SETUP)
            The game starts soon. Watch the TV!
        @elseif ($turnsBefore === false || (! $game->show_numbers && ! ($game->status === \App\Models\Game::PLAYING && $turnsBefore === 0)))
            Hang tight.
        @elseif ($game->status === \App\Models\Game::PLAYING && $turnsBefore === 0)
            <b class="text-yellow-300">It's your turn!</b> Open a wrapped gift or steal one.
        @elseif ($game->status === \App\Models\Game::SETUP)
            The game hasn't started yet. {{ $turnsBefore === 0 ? 'You go first!' : trans_choice(':count player goes|:count players go', $turnsBefore).' before you.' }}
        @else
            {{ trans_choice(':count turn|:count turns', $turnsBefore) }} until yours.
        @endif
    </div>

    @if ($poll)
        @php($choice = $poll->choiceOf($player))
        <section class="rounded-2xl bg-[#0b1a13] p-5 text-left ring-2 ring-yellow-400/60" data-testid="poll">
            <div class="text-sm uppercase tracking-wide text-yellow-300">Question from the host</div>
            <h2 class="mt-1 text-xl font-bold">{{ $poll->question }}</h2>
            <form method="POST" action="{{ route('vote') }}" class="mt-3 grid gap-2">
                @csrf
                @foreach ($poll->options as $index => $option)
                    <button name="choice" value="{{ $index }}" aria-pressed="{{ $choice === $index ? 'true' : 'false' }}"
                            class="rounded-lg border px-4 py-3 text-left text-lg {{ $choice === $index ? 'border-yellow-400 bg-yellow-400/20 font-bold text-yellow-100' : 'border-white/20 bg-white/10 hover:bg-white/20' }}">
                        {{ $choice === $index ? '✓ ' : '' }}{{ $option }}
                    </button>
                @endforeach
            </form>
            <p class="mt-2 text-sm text-stone-400">{{ $choice === null ? 'Tap an answer.' : 'Got it! Tap another answer to change it.' }}</p>
        </section>
    @endif

    @if ($current)
        @php($who = fn ($other) => ($game->show_numbers ? "#{$other->number} " : '').($other->id === $player->id ? 'You' : $other->name))
        <section class="rounded-2xl bg-[#0b1a13] p-5 text-left" data-testid="queue">
            <div class="text-sm uppercase tracking-wide text-stone-400">Now up</div>
            <div class="text-2xl font-extrabold text-yellow-300">{{ $who($current) }}</div>
            @if ($upNext->isNotEmpty())
                <div class="mt-4 text-sm uppercase tracking-wide text-stone-400">Up next</div>
                <ol class="mt-1 space-y-1">
                    @foreach ($upNext as $next)
                        <li class="{{ $next->id === $player->id ? 'font-bold text-yellow-200' : '' }}">{{ $who($next) }}</li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif

    @if ($gifts->isNotEmpty() || $game->status !== \App\Models\Game::SETUP)
        <section class="rounded-2xl bg-[#0b1a13] p-5 text-left" data-testid="gifts">
            <h2 class="mb-3 flex items-baseline justify-between text-lg font-bold">
                Gifts
                <span class="text-sm font-normal text-stone-400">{{ $game->wrappedCount() }} still wrapped</span>
            </h2>
            <ul class="divide-y divide-white/10">
                @forelse ($gifts->sortBy(fn ($gift) => $gift->isLocked()) as $gift)
                    <li class="flex items-center gap-3 py-2 {{ $gift->isLocked() ? 'opacity-60' : '' }}">
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold">{{ $gift->name }}</div>
                            <div class="text-sm text-stone-400">
                                {{ $gift->holder_id === $player->id ? 'You' : $gift->holder?->name }}
                            </div>
                        </div>
                        @if ($gift->isLocked())
                            <span class="rounded bg-yellow-400 px-2 py-0.5 text-xs font-bold text-black">LOCKED</span>
                        @else
                            <span class="tracking-widest text-yellow-300" title="{{ $gift->steal_count }} of {{ \App\Models\Game::MAX_STEALS }} steals">{{ str_repeat('●', $gift->steal_count) }}{{ str_repeat('○', \App\Models\Game::MAX_STEALS - $gift->steal_count) }}</span>
                        @endif
                    </li>
                @empty
                    <li class="py-2 text-stone-400">No gifts opened yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="rounded-2xl bg-[#0b1a13] p-5 text-left" data-testid="history">
            <h2 class="mb-3 text-lg font-bold">History</h2>
            <ol class="space-y-1.5 text-sm">
                @forelse ($history as $line)
                    <li class="{{ $loop->first ? 'font-semibold text-yellow-200' : 'text-stone-300' }}">{{ $line }}</li>
                @empty
                    <li class="text-stone-400">Nothing has happened yet.</li>
                @endforelse
            </ol>
        </section>
    @endif
</main>
@endsection

@push('scripts')
<script type="module">window.onGameUpdated(@json($game->broadcastChannel()), () => location.reload());</script>
@endpush
