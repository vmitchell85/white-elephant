{{-- The game-show stage behind guest pages: a sunburst, a string of lights along the top, and falling snow. --}}
<div aria-hidden="true" class="pointer-events-none fixed inset-0 bg-holly-500"
     style="background-image: radial-gradient(circle at 50% 20%, color-mix(in srgb, var(--color-gold-400) 30%, transparent), transparent 45%), repeating-conic-gradient(from 3deg at 50% 20%, var(--color-holly-400) 0 7.5deg, var(--color-holly-600) 7.5deg 15deg);"></div>
<svg aria-hidden="true" class="pointer-events-none absolute inset-x-0 top-0 z-20 h-[70px] w-full">
    <defs>
        {{-- One tile holds three swags of wire, each with a bulb, so the colors repeat red, gold, white. --}}
        <pattern id="lights" x="-20" width="555" height="70" patternUnits="userSpaceOnUse">
            <path d="M0 10 Q92.5 50 185 10 Q277.5 50 370 10 Q462.5 50 555 10" fill="none" stroke="var(--color-pine-950)" stroke-width="3"/>
            @foreach (['--color-cranberry-500', '--color-gold-400', '--color-snow'] as $i => $color)
                <rect x="{{ 87.5 + $i * 185 }}" y="27" width="10" height="9" rx="2" fill="var(--color-pine-950)"/>
                <ellipse cx="{{ 92.5 + $i * 185 }}" cy="46" rx="8" ry="12" fill="var({{ $color }})" stroke="var(--color-pine-950)" stroke-width="2.5"/>
            @endforeach
        </pattern>
    </defs>
    <rect width="100%" height="70" fill="url(#lights)"/>
</svg>
@include('partials.snow')
