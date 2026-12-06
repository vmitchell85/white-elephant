@extends('layouts.app')

@section('title', 'Host sign in')

@section('content')
<main class="mx-auto flex min-h-screen max-w-sm flex-col justify-center p-6">
    <h1 class="mb-4 text-2xl font-bold">Host control panel</h1>
    @if ($configured)
        <form method="POST" action="{{ route('host.login') }}" class="space-y-3 rounded-2xl bg-black/30 p-6">
            @csrf
            <input type="password" name="password" placeholder="Host password" required autofocus
                   class="w-full rounded-lg border border-white/20 bg-white/10 px-4 py-3 focus:outline-none">
            @error('password')<p class="text-sm text-red-300">{{ $message }}</p>@enderror
            <button class="w-full rounded-lg bg-red-700 py-3 font-bold hover:bg-red-600">Sign in</button>
        </form>
    @else
        <p class="rounded-2xl bg-black/30 p-6">Set the <code>HOST_PASSWORD</code> environment variable to unlock the host panel.</p>
    @endif
</main>
@endsection
