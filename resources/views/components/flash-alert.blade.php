@php
    $messages = collect([
        'success' => session('success'),
        'error' => session('error'),
        'info' => session('info'),
    ])->filter();
@endphp

@if ($messages->isNotEmpty())
    <div class="mx-auto max-w-7xl px-4 pt-5 sm:px-6 lg:px-8">
        @foreach ($messages as $type => $message)
            <div x-data="{ open: true }" x-show="open" x-transition.opacity.duration.150ms role="status"
                 @class([
                     'flex items-start gap-3 rounded-lg border px-4 py-3 text-sm',
                     'border-[#BBF7D0] bg-[#F0FDF4] text-[#166534]' => $type === 'success',
                     'border-[#FECACA] bg-[#FEF2F2] text-[#991B1B]' => $type === 'error',
                     'border-hairline bg-surface text-ink' => $type === 'info',
                 ])>
                <x-icon :name="$type === 'success' ? 'check' : 'info'" class="mt-0.5 size-4 shrink-0" />
                <p class="flex-1">{{ $message }}</p>
                <button type="button" @click="open = false" class="-m-1 rounded p-1 opacity-60 transition hover:opacity-100" aria-label="Tutup">
                    <x-icon name="x" class="size-4" />
                </button>
            </div>
        @endforeach
    </div>
@endif
