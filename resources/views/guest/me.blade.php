@extends('layouts.app')

@section('title', "You're in: {$player->name}")

@php
    $card = 'rounded-3xl border-5 border-pine-950 bg-cream p-5 text-left text-pine-950 shadow-pop-sm';
    $heading = 'text-sm font-black uppercase tracking-widest';
@endphp

@section('content')
@include('partials.stage')
<main class="relative z-10 mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 px-5 pb-10 pt-24 text-center">
    <header>
        <div class="inline-flex -rotate-3 items-center rounded-full bg-pine-950 px-4 py-2 text-sm font-black uppercase tracking-[0.14em] text-gold-400">{{ $game->name }}</div>
        <h1 class="mt-4 font-display text-5xl leading-none text-snow text-shadow-[5px_5px_0_var(--color-pine-950)] text-stroke-4">Hi {{ $player->name }}!</h1>
    </header>

    <div class="-rotate-1 rounded-3xl border-5 border-pine-950 bg-cranberry-500 p-6 text-snow shadow-pop">
        @if (! $game->show_numbers)
            <div class="font-display text-4xl">You're in! 🎁</div>
            <div class="mt-1 font-medium">Keep this page open.</div>
        @elseif ($player->number)
            <div class="{{ $heading }}">Your number</div>
            <div class="font-display text-8xl leading-none text-shadow-[5px_5px_0_var(--color-pine-950)] text-stroke-4" data-testid="number">#{{ $player->number }}</div>
        @else
            <div class="text-lg font-semibold">Your number is drawn when the host starts. Keep this page open.</div>
        @endif
    </div>

    <div class="{{ $card }} p-6 text-center text-xl font-medium" data-testid="turns">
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
            <b class="font-black text-cranberry-600">It's your turn!</b> Open a wrapped gift or steal one.
        @elseif ($game->status === \App\Models\Game::SETUP)
            The game hasn't started yet. {{ $turnsBefore === 0 ? 'You go first!' : trans_choice(':count player goes|:count players go', $turnsBefore).' before you.' }}
        @else
            {{ trans_choice(':count turn|:count turns', $turnsBefore) }} until yours.
        @endif
    </div>

    @if ($poll)
        @php($vote = $poll->voteOf($player))
        @php($writeIns = $poll->allows_write_in ? $poll->writeInGroups() : collect())
        @php($answers = [
            ...collect($poll->options)->map(fn ($option, $index) => ['label' => $option, 'field' => 'choice', 'value' => $index, 'mine' => $vote?->choice === $index]),
            ...$writeIns->map(fn ($group) => ['label' => $group['label'], 'field' => 'answer', 'value' => $group['label'], 'mine' => $group['votes']->contains('id', $vote?->id)]),
        ])
        <section class="{{ $card }} bg-gold-300" data-testid="poll">
            <div class="{{ $heading }}">Question from the host</div>
            <h2 class="mt-1 font-display text-2xl leading-tight">{{ $poll->question }}</h2>
            @if ($answers)
                <form method="POST" action="{{ route('vote') }}" class="mt-3 grid gap-2">
                    @csrf
                    @foreach ($answers as $answer)
                        <button name="{{ $answer['field'] }}" value="{{ $answer['value'] }}" aria-pressed="{{ $answer['mine'] ? 'true' : 'false' }}"
                                class="rounded-2xl border-4 border-pine-950 px-4 py-3 text-left text-lg font-medium {{ $answer['mine'] ? 'bg-cranberry-500 font-bold text-snow' : 'bg-snow hover:bg-cream' }}">
                            {{ $answer['mine'] ? '✓ ' : '' }}{{ $answer['label'] }}
                        </button>
                    @endforeach
                </form>
            @endif
            @if ($poll->allows_write_in)
                <form method="POST" action="{{ route('vote') }}" class="mt-3 flex gap-2">
                    @csrf
                    <input name="answer" required maxlength="60" placeholder="{{ $answers ? 'Or write your own' : 'Type your answer' }}" aria-label="Your answer"
                           class="min-w-0 flex-1 rounded-2xl border-4 border-dashed border-pine-950 bg-snow/60 px-4 py-3 text-lg font-medium placeholder:text-pine-950/50 focus:border-solid focus:bg-snow focus:outline-none">
                    <button class="rounded-2xl border-4 border-pine-950 bg-pine-950 px-4 font-bold text-gold-300">Send</button>
                </form>
            @endif
            <p class="mt-2 text-sm font-medium">
                @if ($vote)
                    Got it! Tap another answer to change it.
                @elseif ($answers)
                    Tap an answer{{ $poll->allows_write_in ? ', or write your own' : '' }}.
                @else
                    Type an answer and send it.
                @endif
            </p>
        </section>
    @endif

    @if ($current)
        @php($who = fn ($other) => ($game->show_numbers ? "#{$other->number} " : '').($other->id === $player->id ? 'You' : $other->name))
        <section class="{{ $card }}" data-testid="queue">
            <div class="{{ $heading }} text-cranberry-600">Now up</div>
            <div class="font-display text-3xl">{{ $who($current) }}</div>
            @if ($upNext->isNotEmpty())
                <div class="{{ $heading }} mt-4">Up next</div>
                <ol class="mt-1 space-y-1 font-medium">
                    @foreach ($upNext as $next)
                        <li class="{{ $next->id === $player->id ? 'font-black text-cranberry-600' : '' }}">{{ $who($next) }}</li>
                    @endforeach
                </ol>
            @endif
        </section>
    @endif

    @if ($gifts->isNotEmpty() || $game->status !== \App\Models\Game::SETUP)
        <section class="{{ $card }}" data-testid="gifts">
            <h2 class="mb-2 flex items-baseline justify-between font-display text-2xl">
                Gifts
                <span class="font-sans text-sm font-medium">{{ $game->wrappedCount() }} still wrapped</span>
            </h2>
            <ul class="divide-y-2 divide-dashed divide-pine-950/20">
                @forelse ($gifts->sortBy(fn ($gift) => $gift->isLocked()) as $gift)
                    <li class="flex items-center gap-3 py-2 {{ $gift->isLocked() ? 'opacity-60' : '' }}">
                        <div class="min-w-0 flex-1">
                            <div class="font-semibold">{{ $gift->name }}</div>
                            <div class="text-sm">
                                {{ $gift->holder_id === $player->id ? 'You' : $gift->holder?->name }}
                            </div>
                        </div>
                        @if ($gift->isLocked())
                            <span class="rounded-full border-2 border-pine-950 bg-gold-400 px-2 py-0.5 text-xs font-black">LOCKED</span>
                        @else
                            <span class="tracking-widest text-cranberry-500" title="{{ $gift->steal_count }} of {{ \App\Models\Game::MAX_STEALS }} steals">{{ str_repeat('●', $gift->steal_count) }}{{ str_repeat('○', \App\Models\Game::MAX_STEALS - $gift->steal_count) }}</span>
                        @endif
                    </li>
                @empty
                    <li class="py-2">No gifts opened yet.</li>
                @endforelse
            </ul>
        </section>

        <section class="{{ $card }}" data-testid="history">
            <h2 class="mb-2 font-display text-2xl">History</h2>
            <ol class="space-y-1.5 text-sm">
                @forelse ($history as $line)
                    <li class="{{ $loop->first ? 'font-bold text-cranberry-600' : 'font-medium' }}">{{ $line }}</li>
                @empty
                    <li>Nothing has happened yet.</li>
                @endforelse
            </ol>
        </section>
    @endif
</main>
@endsection

@push('scripts')
{{-- Refresh on every change, except while a written-in answer waits unsent, so the guest doesn't lose it. Sending reloads the page anyway. --}}
<script type="module">
    const unsent = () => [...document.querySelectorAll('input[name=answer]')].some((input) => input.value !== input.defaultValue);
    window.onGameUpdated(@json($game->broadcastChannel()), () => unsent() || location.reload());
</script>
@endpush
