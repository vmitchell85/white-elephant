@extends('layouts.app')

@section('title', "Join {$game->name}")

@section('content')
@include('partials.snow')
<main class="relative z-10 mx-auto flex min-h-screen max-w-md flex-col justify-center gap-6 p-6">
    <div class="text-center">
        <div class="text-6xl">🎁</div>
        <h1 class="mt-3 text-3xl font-extrabold">{{ $game->name }}</h1>
        <p class="mt-1 text-stone-400">White Elephant gift exchange</p>
    </div>

    @if ($game->acceptsPlayers())
        <form method="POST" action="{{ route('join') }}" class="space-y-4 rounded-2xl bg-[#0b1a13] p-6">
            @csrf
            <label class="block">
                <span class="text-sm text-stone-300">Your name</span>
                <input name="name" value="{{ old('name') }}" required maxlength="40" autofocus autocomplete="given-name"
                       class="mt-1 w-full rounded-lg border border-white/20 bg-white/10 px-4 py-3 text-lg focus:border-red-500 focus:outline-none">
            </label>
            @error('name')<p class="text-sm text-red-300">{{ $message }}</p>@enderror
            @error('game')<p class="text-sm text-red-300">{{ $message }}</p>@enderror
            <button class="w-full rounded-lg bg-red-700 py-3 text-lg font-bold hover:bg-red-600">Join the game</button>
        </form>
    @else
        <p class="rounded-2xl bg-[#0b1a13] p-6 text-center">The game is wrapping up, so it can't take new players. Ask the host!</p>
    @endif
</main>
@endsection
