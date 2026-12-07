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
</main>
@endsection

@push('scripts')
<script type="module">window.onGameUpdated(() => location.reload());</script>
@endpush
