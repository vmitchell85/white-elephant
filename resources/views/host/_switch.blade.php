{{-- A submit button drawn as an on/off switch. Needs $on and $label; the surrounding form sends the new value. --}}
<button role="switch" aria-checked="{{ $on ? 'true' : 'false' }}" class="flex items-center gap-2 rounded-md px-2 py-1 text-sm hover:bg-pine-800">
    <span class="relative inline-block h-5 w-9 shrink-0 rounded-full transition-colors {{ $on ? 'bg-gold-400' : 'bg-pine-600' }}">
        <span class="absolute top-0.5 size-4 rounded-full bg-cream transition-all {{ $on ? 'left-[1.125rem]' : 'left-0.5' }}"></span>
    </span>
    {{ $label }}
</button>
