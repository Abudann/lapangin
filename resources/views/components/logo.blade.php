@props(['href' => null, 'light' => false])

@php $tag = $href ? 'a' : 'span'; @endphp

<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->merge(['class' => 'inline-flex items-center gap-2.5 rounded-md focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-court focus-visible:ring-offset-2']) }}>
    <span @class([
        'grid size-8 place-items-center rounded-lg',
        'bg-court text-white' => ! $light,
        'bg-white/10 text-white ring-1 ring-inset ring-white/15' => $light,
    ])>
        <svg viewBox="0 0 24 24" class="size-[18px]" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" aria-hidden="true">
            <rect x="3.5" y="5.5" width="17" height="13" rx="1.2" />
            <path d="M12 5.5v13" />
            <path d="M3.5 9.5h2.5v5H3.5M20.5 9.5H18v5h2.5" />
        </svg>
    </span>
    <span @class(['font-display text-[17px] font-extrabold tracking-tight', 'text-ink' => ! $light, 'text-white' => $light])>
        Lapang<span @class(['text-court' => ! $light, 'text-court-ring' => $light])>In</span>
    </span>
</{{ $tag }}>
