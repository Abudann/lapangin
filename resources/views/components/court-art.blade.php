{{--
    Ilustrasi garis lapangan top-down per cabang olahraga.
    tone: solid (permukaan berwarna, garis putih) | line (tanpa latar, garis hijau court) | ghost (garis putih samar untuk latar gelap)
--}}
@props(['kategori' => 'futsal', 'tone' => 'solid'])

@php
    $surface = [
        'futsal' => '#2E6B4A',
        'mini-soccer' => '#2A6143',
        'badminton' => '#2F5D6E',
        'padel' => '#2C4F7C',
        'basket' => '#A8643A',
    ][$kategori] ?? '#2E6B4A';

    $stroke = match ($tone) {
        'line' => '#0F766E',
        'ghost' => 'rgba(255,255,255,0.16)',
        default => 'rgba(255,255,255,0.82)',
    };

    $solid = $tone === 'solid';
@endphp

<svg {{ $attributes->merge(['class' => 'block h-full w-full']) }} viewBox="0 0 320 200" preserveAspectRatio="xMidYMid slice"
     xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Ilustrasi lapangan {{ str_replace('-', ' ', $kategori) }}">
    @if ($solid)
        <rect width="320" height="200" fill="{{ $surface }}" />
        @if (in_array($kategori, ['futsal', 'mini-soccer']))
            @for ($i = 0; $i < 8; $i += 2)
                <rect x="{{ $i * 40 }}" y="0" width="40" height="200" fill="#fff" opacity="0.035" />
            @endfor
        @elseif ($kategori === 'basket')
            @for ($y = 12; $y < 200; $y += 14)
                <line x1="0" y1="{{ $y }}" x2="320" y2="{{ $y }}" stroke="#000" stroke-opacity="0.06" stroke-width="1" />
            @endfor
        @endif
        {{-- Vignette tipis supaya tidak terlihat datar --}}
        <rect width="320" height="200" fill="url(#vignette-{{ $kategori }})" />
        <defs>
            <radialGradient id="vignette-{{ $kategori }}" cx="50%" cy="45%" r="75%">
                <stop offset="60%" stop-color="#000" stop-opacity="0" />
                <stop offset="100%" stop-color="#000" stop-opacity="0.22" />
            </radialGradient>
        </defs>
    @endif

    <g fill="none" stroke="{{ $stroke }}" stroke-width="{{ $tone === 'line' ? 2.25 : 2 }}" stroke-linecap="round" stroke-linejoin="round">
        @switch($kategori)
            @case('badminton')
                <rect x="28" y="40" width="264" height="120" />
                <line x1="28" y1="49" x2="292" y2="49" />
                <line x1="28" y1="151" x2="292" y2="151" />
                <line x1="121" y1="40" x2="121" y2="160" />
                <line x1="199" y1="40" x2="199" y2="160" />
                <line x1="43" y1="40" x2="43" y2="160" />
                <line x1="277" y1="40" x2="277" y2="160" />
                <line x1="28" y1="100" x2="121" y2="100" />
                <line x1="199" y1="100" x2="292" y2="100" />
                <line x1="160" y1="32" x2="160" y2="168" stroke-width="3" />
                @break

            @case('padel')
                <rect x="34" y="34" width="252" height="132" rx="2" stroke-dasharray="4 5" stroke-opacity="0.55" />
                <rect x="40" y="40" width="240" height="120" />
                <line x1="77" y1="40" x2="77" y2="160" />
                <line x1="243" y1="40" x2="243" y2="160" />
                <line x1="77" y1="100" x2="243" y2="100" />
                <line x1="160" y1="34" x2="160" y2="166" stroke-width="3" />
                @break

            @case('basket')
                <rect x="30" y="20" width="260" height="160" />
                <rect x="30" y="76" width="92" height="48" />
                <circle cx="122" cy="100" r="24" />
                <path d="M30 34 L83.7 34 A76 76 0 0 1 83.7 166 L30 166" />
                <line x1="40" y1="88" x2="40" y2="112" stroke-width="3" />
                <circle cx="46.5" cy="100" r="4.5" />
                <path d="M290 76 A24 24 0 0 0 290 124" />
                @break

            @case('mini-soccer')
                <rect x="20" y="20" width="280" height="160" />
                <line x1="160" y1="20" x2="160" y2="180" />
                <circle cx="160" cy="100" r="24" />
                <rect x="20" y="58" width="44" height="84" />
                <rect x="20" y="80" width="16" height="40" />
                <rect x="256" y="58" width="44" height="84" />
                <rect x="284" y="80" width="16" height="40" />
                <path d="M64 86 A18 18 0 0 1 64 114" />
                <path d="M256 86 A18 18 0 0 0 256 114" />
                <rect x="12" y="88" width="8" height="24" />
                <rect x="300" y="88" width="8" height="24" />
                @break

            @default
                <rect x="20" y="20" width="280" height="160" />
                <line x1="160" y1="20" x2="160" y2="180" />
                <circle cx="160" cy="100" r="24" />
                <path d="M20 62 A34 34 0 0 1 54 96 L54 104 A34 34 0 0 1 20 138" />
                <path d="M300 62 A34 34 0 0 0 266 96 L266 104 A34 34 0 0 0 300 138" />
                <rect x="12" y="86" width="8" height="28" />
                <rect x="300" y="86" width="8" height="28" />
        @endswitch
    </g>

    @if (in_array($kategori, ['futsal', 'mini-soccer']))
        <circle cx="160" cy="100" r="2.2" fill="{{ $stroke }}" />
    @endif
</svg>
