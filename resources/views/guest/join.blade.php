@extends('layouts.app')

@section('title', "Join {$game->name}")

@php
    $card = 'w-full rounded-3xl border-5 border-pine-950 bg-cream p-6 text-pine-950 shadow-pop';
@endphp

@section('content')
@include('partials.stage')
<main class="relative z-10 mx-auto flex min-h-screen max-w-md flex-col justify-center gap-8 px-5 pb-10 pt-24">
    <header class="text-center">
        <div class="inline-flex -rotate-3 items-center rounded-full bg-pine-950 px-4 py-2 text-sm font-black uppercase tracking-[0.14em] text-gold-400">Christmas gift swap</div>
        <h1 class="mt-4 font-display text-5xl leading-none text-snow text-shadow-[5px_5px_0_var(--color-pine-950)] text-stroke-4">{{ $game->name }}</h1>
    </header>

    @if ($game->acceptsPlayers())
        <form method="POST" action="{{ route('join') }}" class="{{ $card }} rotate-1">
            @csrf
            <label for="name" class="block text-sm font-black uppercase tracking-widest">Your name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="40" autofocus autocomplete="given-name"
                   class="mt-2.5 h-16 w-full rounded-2xl border-4 border-pine-950 bg-snow px-4.5 text-xl font-medium focus:outline-none focus:ring-4 focus:ring-gold-400">
            @error('name')<p class="mt-2.5 text-sm font-bold text-cranberry-600" role="alert">{{ $message }}</p>@enderror
            @error('game')<p class="mt-2.5 text-sm font-bold text-cranberry-600" role="alert">{{ $message }}</p>@enderror
            <button class="mt-6 flex h-19 w-full items-center justify-center gap-3 rounded-2xl border-5 border-pine-950 bg-cranberry-500 font-display text-[32px] tracking-[0.02em] text-snow shadow-press text-stroke-2 hover:bg-cranberry-400 active:translate-y-1">
                <span aria-hidden="true" class="text-[26px] text-stroke-0">🎁</span>
                Join the game
            </button>
        </form>
    @else
        <p class="{{ $card }} text-center text-lg font-medium">The game is wrapping up, so it can't take new players. Ask the host!</p>
    @endif
</main>
@endsection
