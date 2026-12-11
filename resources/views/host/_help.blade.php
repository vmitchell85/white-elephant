{{-- A small "?" button that shows a tooltip on hover or focus. Needs $id, $label (what the button asks), and $text. --}}
<div class="group relative">
    <button type="button" class="flex size-5 items-center justify-center rounded-full border border-sage/60 text-xs font-bold text-sage hover:border-cream hover:text-cream" aria-label="{{ $label }}" aria-describedby="{{ $id }}">?</button>
    <div id="{{ $id }}" role="tooltip" class="invisible absolute right-0 top-7 z-20 w-72 rounded-md bg-pine-700 p-3 text-xs leading-relaxed text-cream opacity-0 shadow-lg shadow-black/40 transition-opacity group-focus-within:visible group-focus-within:opacity-100 group-hover:visible group-hover:opacity-100">
        {{ $text }}
    </div>
</div>
