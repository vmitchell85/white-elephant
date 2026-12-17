@extends('layouts.app')

@section('title', "Answers: {$game->name}")

@php
    $chunky = 'rounded-xl border-3 border-pine-950 px-4 py-1.5 font-display text-lg tracking-wide shadow-[0_4px_0_var(--color-pine-950)] active:translate-y-0.5 active:shadow-[0_2px_0_var(--color-pine-950)]';
    $gold = 'bg-gold-400 text-pine-950 hover:bg-gold-300';
    $panel = 'rounded-2xl border-3 border-pine-950 bg-pine-900 shadow-pop-sm';
    $input = 'min-w-0 flex-1 rounded-md border border-pine-600 bg-pine-950 px-3 py-1.5 text-cream placeholder:text-sage/60 focus:border-gold-400 focus:outline-none';
    $remove = 'rounded px-2 py-1 text-sm text-cranberry-400 hover:bg-cranberry-500/15';
@endphp

@section('content')
<div class="min-h-screen bg-stage bg-fixed text-cream">
    <header class="flex items-center gap-3 border-b-3 border-pine-950 bg-pine-900 px-4 py-2">
        <a href="{{ route('host') }}" class="rounded-md bg-pine-800 px-2.5 py-1 text-sm hover:bg-pine-700">← Back to the game</a>
        <h1 class="min-w-0 truncate font-display text-xl">{{ $game->name }}</h1>
    </header>

    <main class="mx-auto max-w-2xl space-y-4 px-4 py-6">
        <div class="{{ $panel }} px-5 py-4">
            <div class="text-xs font-semibold uppercase tracking-wide text-gold-300">Written-in answers</div>
            <h2 class="mt-1 font-display text-3xl">{{ $poll->question }}</h2>
            <p class="mt-2 text-sm text-sage">Rename an answer by typing a new name. Type the name of another answer{{ $poll->options ? ' or one of your options' : '' }} to combine them. To split one guest off, change just their answer.</p>
        </div>

        <datalist id="answer-names">
            @foreach ([...$poll->options, ...$groups->pluck('label')] as $name)
                <option value="{{ $name }}"></option>
            @endforeach
        </datalist>

        @forelse ($groups as $group)
            <section class="{{ $panel }} px-5 py-4" data-testid="answer-group">
                <div class="flex items-center gap-2">
                    <form method="POST" action="{{ route('host.poll.answers.update') }}" class="flex min-w-0 flex-1 gap-2">
                        @csrf @method('PATCH')
                        @foreach ($group['votes'] as $vote)
                            <input type="hidden" name="votes[]" value="{{ $vote->id }}">
                        @endforeach
                        <input name="answer" value="{{ $group['label'] }}" required maxlength="60" list="answer-names" aria-label="Answer" class="{{ $input }} font-semibold">
                        <button class="{{ $chunky }} {{ $gold }} py-0.5 text-base">Save</button>
                    </form>
                    <span class="w-20 text-right text-sm tabular-nums text-sage">{{ trans_choice(':count guest|:count guests', $group['votes']->count()) }}</span>
                    <form method="POST" action="{{ route('host.poll.answers.destroy') }}" onsubmit="return confirm('Remove this answer for {{ $group['votes']->count() }} {{ Str::plural('guest', $group['votes']->count()) }}? They can answer again.')">
                        @csrf @method('DELETE')
                        @foreach ($group['votes'] as $vote)
                            <input type="hidden" name="votes[]" value="{{ $vote->id }}">
                        @endforeach
                        <button class="{{ $remove }}">Remove</button>
                    </form>
                </div>

                @if ($group['votes']->count() > 1)
                    <ul class="mt-3 space-y-1.5 border-t border-pine-800 pt-3">
                        @foreach ($group['votes'] as $vote)
                            <li class="flex items-center gap-2 text-sm">
                                <span class="w-40 truncate text-sage"><b class="font-semibold text-cream">{{ $vote->player->name }}</b> wrote “{{ $vote->answer }}”</span>
                                <form method="POST" action="{{ route('host.poll.answers.update') }}" class="flex min-w-0 flex-1 gap-2">
                                    @csrf @method('PATCH')
                                    <input type="hidden" name="votes[]" value="{{ $vote->id }}">
                                    <input name="answer" value="{{ $group['label'] }}" required maxlength="60" list="answer-names" aria-label="{{ $vote->player->name }}'s answer counts as" class="{{ $input }} py-1 text-sm">
                                    <button class="rounded-md bg-pine-800 px-2.5 py-1 hover:bg-pine-700">Move</button>
                                </form>
                                <form method="POST" action="{{ route('host.poll.answers.destroy') }}">
                                    @csrf @method('DELETE')
                                    <input type="hidden" name="votes[]" value="{{ $vote->id }}">
                                    <button class="{{ $remove }}" aria-label="Remove {{ $vote->player->name }}'s answer">✕</button>
                                </form>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        @empty
            <p class="{{ $panel }} px-5 py-4 text-sage">No written-in answers yet. They show up here as guests send them.</p>
        @endforelse
    </main>
</div>
@endsection

@push('scripts')
{{-- Show new answers as guests send them, unless the host is typing. --}}
<script type="module">
    window.onGameUpdated(@json($game->broadcastChannel()), () => {
        const typing = document.activeElement?.matches('input') && document.activeElement.value !== document.activeElement.defaultValue;
        if (!typing) location.reload();
    });
</script>
@endpush
