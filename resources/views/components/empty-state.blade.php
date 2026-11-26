@props(['title', 'description' => null])

<div {{ $attributes->merge(['class' => 'flex flex-col items-center rounded-xl border border-dashed border-hairline bg-surface px-6 py-14 text-center']) }}>
    <div class="h-12 w-20 text-ink-muted/60">
        <x-court-art kategori="futsal" tone="line" class="!text-ink-muted opacity-40" />
    </div>
    <h3 class="mt-4 text-base font-semibold">{{ $title }}</h3>
    @if ($description)
        <p class="mt-1 max-w-sm text-sm text-ink-secondary">{{ $description }}</p>
    @endif
    @if (trim($slot))
        <div class="mt-5">{{ $slot }}</div>
    @endif
</div>
