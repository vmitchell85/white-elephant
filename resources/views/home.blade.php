@extends('layouts.app')

@section('title', 'White Elephant')

@php
    $card = 'space-y-4 rounded-2xl bg-[#0b1a13] p-6';
    $field = 'mt-1 w-full rounded-lg border border-white/20 bg-white/10 px-4 py-3 focus:border-red-500 focus:outline-none';
@endphp

@section('content')
@include('partials.snow')
<main class="relative z-10 mx-auto flex min-h-screen max-w-3xl flex-col justify-center gap-8 p-6">
    <div class="text-center">
        <img src="{{ asset('elephant.webp') }}" alt="" class="mx-auto h-40 w-auto">
        <h1 class="mt-3 text-4xl font-extrabold">White Elephant</h1>
        <p class="mt-2 text-lg text-stone-300">Run a gift exchange from your phone. Guests join with a code, and the TV shows every open and steal.</p>
    </div>

    <div class="grid gap-6 md:grid-cols-2">
        <form method="POST" action="{{ route('find') }}" class="{{ $card }} flex flex-col">
            @csrf
            <h2 class="text-xl font-bold">Join a game</h2>
            <label class="block">
                <span class="text-sm text-stone-300">Game code from the TV screen</span>
                <input name="code" value="{{ old('code') }}" required maxlength="8" autocomplete="off" autocapitalize="characters" spellcheck="false" placeholder="ABCD"
                       class="{{ $field }} text-center font-mono text-3xl font-bold uppercase tracking-[0.3em] placeholder:text-white/20">
            </label>
            @error('code')<p class="text-sm text-red-300">{{ $message }}</p>@enderror
            <button class="mt-auto w-full rounded-lg bg-red-700 py-3 text-lg font-bold hover:bg-red-600">Join</button>
        </form>

        <form method="POST" action="{{ route('games.store') }}" class="{{ $card }} flex flex-col">
            @csrf
            <h2 class="text-xl font-bold">Host a game</h2>
            <label class="block">
                <span class="text-sm text-stone-300">Event name</span>
                <input name="name" value="{{ old('name') }}" required maxlength="80" placeholder="Smith Family Christmas"
                       class="{{ $field }} text-lg">
            </label>
            @error('name')<p class="text-sm text-red-300">{{ $message }}</p>@enderror
            <p class="text-sm text-stone-400">You'll get a join code for guests and a private link to run the game. Games are deleted after {{ \App\Models\Game::KEEP_DAYS }} days.</p>
            <button class="mt-auto w-full rounded-lg border border-white/30 py-3 text-lg font-bold hover:bg-white/10">Create a game</button>
        </form>
    </div>
</main>
@endsection
