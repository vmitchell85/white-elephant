{{-- A small "Edit" button that opens a dialog to rename a player or gift. Needs $id, $action, $label, $value, and $max. --}}
<button type="button" class="rounded px-1.5 py-0.5 text-xs text-sage hover:bg-pine-700 hover:text-cream" onclick="document.getElementById('{{ $id }}').showModal()" aria-label="Edit {{ $value }}">Edit</button>
<dialog id="{{ $id }}" class="m-auto w-full max-w-sm rounded-xl bg-pine-800 p-5 text-cream backdrop:bg-black/70">
    <form method="POST" action="{{ $action }}" class="space-y-4">
        @csrf @method('PATCH')
        <label class="block">
            <span class="text-sm text-sage">{{ $label }}</span>
            <input name="name" value="{{ $value }}" required maxlength="{{ $max }}" autofocus
                   class="mt-1 w-full rounded-md border border-pine-600 bg-pine-950 px-3 py-2 focus:border-gold-400 focus:outline-none">
        </label>
        <div class="flex justify-end gap-2">
            <button type="button" class="rounded-md px-3 py-1.5 text-sm hover:bg-pine-700" onclick="this.closest('dialog').close()">Cancel</button>
            <button class="rounded-md bg-cranberry-500 px-4 py-1.5 font-semibold hover:bg-cranberry-400">Save</button>
        </div>
    </form>
</dialog>
