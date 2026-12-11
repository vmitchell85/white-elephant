@extends('layouts.app')

@section('title', 'White Elephant')

@php
    $card = 'flex w-full max-w-125 flex-col rounded-3xl border-5 border-pine-950 p-6 shadow-pop md:p-8';
    $label = 'mt-6 block text-sm font-black uppercase tracking-widest';
    $field = 'w-full rounded-2xl border-4 border-pine-950 bg-snow text-pine-950 focus:outline-none focus:ring-4 focus:ring-gold-400';
@endphp

@section('content')
@include('partials.stage')
<main class="relative z-10 flex min-h-screen flex-col items-center px-5 pb-16 pt-24 text-pine-950 md:pt-16">
    <header class="flex flex-col items-center text-center">
        <div class="inline-flex -rotate-3 items-center gap-2.5 rounded-full bg-pine-950 px-4.5 py-2.5 text-[15px] font-black uppercase tracking-[0.14em] text-gold-400">
            <span class="size-2.5 rounded-full bg-cranberry-500 ring-3 ring-cranberry-500/35"></span>
            Christmas gift swap
            <span class="size-2.5 rounded-full bg-cranberry-500 ring-3 ring-cranberry-500/35"></span>
        </div>
        <h1 class="mt-4.5 font-display text-7xl leading-[0.95] tracking-[0.01em] text-shadow-[5px_5px_0_var(--color-pine-950)] text-stroke-4 md:text-[124px] md:text-shadow-[8px_8px_0_var(--color-pine-950)] md:text-stroke-6">
            <span class="inline-block rotate-2 text-gold-400">White</span>
            <span class="inline-block -rotate-2 text-cranberry-500">Elephant</span>
        </h1>
        <p class="mt-5.5 max-w-155 text-lg font-medium leading-[1.45] text-snow md:text-[21px]">
            Run a gift exchange from your phone. Guests join with a code and follow <b class="font-black text-gold-400">every open and steal.</b>
        </p>
    </header>

    <div class="mt-10 flex w-full flex-col items-center gap-10 md:flex-row md:items-stretch md:justify-center">
        <form method="POST" action="{{ route('find') }}" class="{{ $card }} -rotate-[1.5deg] bg-cranberry-500 text-snow">
            @csrf
            <h2 class="font-display text-[40px] leading-none">Join a game</h2>
            <label for="code" class="{{ $label }}">Game code</label>
            <div class="mb-6 mt-3.5 flex items-center gap-3 md:gap-4.5">
                <input id="code" name="code" value="{{ old('code') }}" required maxlength="4" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABCD"
                       class="{{ $field }} h-24 min-w-0 flex-1 pl-[0.3em] text-center font-display text-4xl uppercase tracking-[0.3em] placeholder:text-pine-950/20 md:h-32 md:text-[64px]">
                <button class="mb-2 flex size-24 shrink-0 flex-col items-center justify-center rounded-full border-5 border-pine-950 bg-holly-500 font-display text-[28px] leading-none text-snow md:text-[34px] shadow-[0_10px_0_var(--color-pine-950),inset_0_-10px_0_rgb(0_0_0/0.18),inset_0_8px_0_rgb(255_255_255/0.35)] text-stroke-2 hover:bg-holly-400 active:translate-y-1 md:size-34">
                    <span aria-hidden="true" class="text-[28px] text-stroke-0">⭐</span>
                    Join
                </button>
            </div>
            @error('code')<p class="-mt-3 mb-6 rounded-xl bg-pine-950 px-3 py-2 text-sm font-semibold text-gold-300" role="alert">{{ $message }}</p>@enderror
            <p class="mt-auto border-t-3 border-dashed border-pine-950/30 pt-4.5 text-[15px] font-medium leading-[1.45]">4 letters. Ask your host for it.</p>
        </form>

        <form method="POST" action="{{ route('games.store') }}" class="{{ $card }} rotate-[1.5deg] bg-cream">
            @csrf
            <h2 class="font-display text-[40px] leading-none">Host a game</h2>
            <label for="name" class="{{ $label }}">Event name</label>
            <input id="name" name="name" value="{{ old('name') }}" required maxlength="80" placeholder="Smith Family Christmas"
                   class="{{ $field }} mt-2.5 h-16 px-4.5 text-xl font-medium placeholder:text-pine-950/40">
            @error('name')<p class="mt-2.5 text-sm font-bold text-cranberry-600" role="alert">{{ $message }}</p>@enderror
            <p class="mb-7 mt-2.5 text-[15px] font-medium leading-[1.45]">You'll get a join code for guests and a private link to run the game. Games are deleted after {{ \App\Models\Game::KEEP_DAYS }} days.</p>
            <button class="mt-auto flex h-19 items-center justify-center gap-3 rounded-2xl border-5 border-pine-950 bg-cranberry-500 font-display text-[32px] tracking-[0.02em] text-snow shadow-press text-stroke-2 hover:bg-cranberry-400 active:translate-y-1">
                <span aria-hidden="true" class="text-[26px] text-stroke-0">🎁</span>
                Create a game
            </button>
        </form>
    </div>
</main>
@endsection
