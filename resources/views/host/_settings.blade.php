{{-- The settings dialog: the event name, what the screens list under "Up next", and resetting the game. Uses the host panel's $modal, $label, $field, $chunky, and $red. --}}
<dialog id="settings" class="{{ $modal }}">
    <form method="POST" action="{{ route('host.settings') }}">
        @csrf @method('PATCH')
        <h2 class="font-display text-3xl">Settings</h2>
        <label class="mt-4 block">
            <span class="{{ $label }}">Event name</span>
            <input name="name" value="{{ old('name', $game->name) }}" required maxlength="80" class="{{ $field }} mt-1.5">
        </label>

        <div class="{{ $label }} mt-5">Up next</div>
        <label class="mt-2 flex cursor-pointer items-center gap-3 font-medium">
            <input type="checkbox" name="show_up_next" value="1" @checked($game->show_up_next) class="peer sr-only">
            <span class="relative inline-block h-5 w-9 shrink-0 rounded-full bg-pine-600 transition-colors peer-checked:bg-gold-400 peer-focus-visible:ring-3 peer-focus-visible:ring-gold-300 after:absolute after:left-0.5 after:top-0.5 after:size-4 after:rounded-full after:bg-cream after:transition-all peer-checked:after:left-[1.125rem]"></span>
            Show who's up next on the TV and guests' phones
        </label>
        <label class="mt-3 flex items-center gap-3 font-medium">
            <input type="number" name="up_next_count" value="{{ old('up_next_count', $game->up_next_count) }}" required min="1" max="{{ \App\Models\Game::MAX_UP_NEXT }}" class="{{ $field }} max-w-20 text-center tabular-nums">
            people listed after whoever is up now
        </label>
        <p class="mt-1.5 text-xs font-medium">You always see the whole turn order here.</p>

        <div class="mt-5 flex justify-end gap-2">
            <button type="button" class="rounded-xl px-4 py-1.5 font-semibold hover:bg-pine-950/10" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="{{ $chunky }} {{ $red }}">Save</button>
        </div>
    </form>

    <div class="mt-6 flex items-center gap-4 border-t-3 border-dashed border-pine-950/25 pt-4">
        <p class="flex-1 text-sm font-medium"><b>Reset the game.</b> Removes every player, gift, question, and the action log. This can't be undone.</p>
        <form method="POST" action="{{ route('host.reset') }}" onsubmit="return confirm('Reset the whole game? This removes every player, gift, and the action log, and it can\'t be undone.')">
            @csrf
            <button class="rounded-xl border-3 border-cranberry-600 px-3 py-1 font-semibold text-cranberry-600 hover:bg-cranberry-500 hover:text-snow">Reset</button>
        </form>
    </div>
</dialog>
