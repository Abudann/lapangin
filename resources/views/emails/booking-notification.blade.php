@php
    $badgeStyles = match ($badgeTone) {
        'rose' => 'background-color:#FFF1F2; color:#BE123C; border:1px solid #FECDD3;',
        'amber' => 'background-color:#FFFBEB; color:#B45309; border:1px solid #FDE68A;',
        default => 'background-color:#ECFDF5; color:#047857; border:1px solid #A7F3D0;',
    };

    $highlightStyles = match ($highlightTone) {
        'rose' => [
            'box' => 'background-color:#FFF1F2; border:1px solid #FECDD3;',
            'title' => 'color:#9F1239;',
            'body' => 'color:#881337;',
        ],
        'amber' => [
            'box' => 'background-color:#FFFBEB; border:1px solid #FDE68A;',
            'title' => 'color:#92400E;',
            'body' => 'color:#78350F;',
        ],
        default => [
            'box' => 'background-color:#ECFDF5; border:1px solid #A7F3D0;',
            'title' => 'color:#065F46;',
            'body' => 'color:#047857;',
        ],
    };
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $subjectLine }}</title>
</head>
<body style="margin:0; padding:0; background-color:#F4F6F5; font-family:-apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif; color:#111814;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F4F6F5; padding:28px 14px;">
        <tr>
            <td align="center">
                <table role="presentation" width="600" cellspacing="0" cellpadding="0" border="0" style="width:100%; max-width:600px; background-color:#FFFFFF; border:1px solid #E2E7E4; border-radius:14px; overflow:hidden;">
                    {{-- Header Brand LapangIn --}}
                    <tr>
                        <td style="background-color:#0F766E; padding:22px 28px;">
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                    <td style="font-size:22px; font-weight:800; letter-spacing:-0.02em; color:#FFFFFF;">
                                        Lapang<span style="color:#99F6E4;">In</span>
                                    </td>
                                    <td align="right" style="font-size:11px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:#CCFBF1;">
                                        Notifikasi Resmi
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>

                    {{-- Body Utama --}}
                    <tr>
                        <td style="padding:28px 28px 24px 28px;">
                            <div style="margin-bottom:14px;">
                                <span style="display:inline-block; padding:5px 12px; border-radius:999px; font-size:12px; font-weight:700; {{ $badgeStyles }}">
                                    {{ $badgeLabel }}
                                </span>
                            </div>

                            <h1 style="margin:0 0 12px 0; font-size:21px; line-height:1.35; font-weight:800; color:#111814;">
                                {{ $headline }}
                            </h1>

                            <p style="margin:0 0 10px 0; font-size:14px; line-height:1.6; color:#33413A;">
                                Halo, <strong>{{ $memberName }}</strong>,
                            </p>

                            <p style="margin:0 0 20px 0; font-size:14px; line-height:1.65; color:#33413A;">
                                {{ $introText }}
                            </p>

                            {{-- Ringkasan Transaksi --}}
                            @if (! empty($details))
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#F8FAF9; border:1px solid #E2E7E4; border-radius:10px; margin-bottom:20px;">
                                    @foreach ($details as $idx => $item)
                                        <tr>
                                            <td style="padding:10px 16px; width:38%; font-size:12px; font-weight:600; color:#5A6660; vertical-align:top; {{ $idx > 0 ? 'border-top:1px solid #E8ECEA;' : '' }}">
                                                {{ $item['label'] }}
                                            </td>
                                            <td style="padding:10px 16px; font-size:13px; font-weight:700; color:#111814; vertical-align:top; {{ $idx > 0 ? 'border-top:1px solid #E8ECEA;' : '' }}">
                                                {{ $item['value'] }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </table>
                            @endif

                            {{-- Kotak Informasi Tambahan / Catatan Admin --}}
                            @if ($highlightTitle || $highlightBody)
                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="{{ $highlightStyles['box'] }} border-radius:10px; margin-bottom:22px;">
                                    <tr>
                                        <td style="padding:14px 16px;">
                                            @if ($highlightTitle)
                                                <div style="font-size:13px; font-weight:700; margin-bottom:4px; {{ $highlightStyles['title'] }}">
                                                    {{ $highlightTitle }}
                                                </div>
                                            @endif
                                            @if ($highlightBody)
                                                <div style="font-size:13px; line-height:1.6; {{ $highlightStyles['body'] }}">
                                                    {{ $highlightBody }}
                                                </div>
                                            @endif
                                        </td>
                                    </tr>
                                </table>
                            @endif

                            {{-- Tombol CTA Utama --}}
                            <table role="presentation" cellspacing="0" cellpadding="0" border="0" style="margin:0 0 14px 0;">
                                <tr>
                                    <td align="center" style="border-radius:8px; background-color:#0F766E;">
                                        <a href="{{ $ctaUrl }}" target="_blank" rel="noopener" style="display:inline-block; padding:12px 22px; font-size:14px; font-weight:700; color:#FFFFFF; text-decoration:none; border-radius:8px;">
                                            {{ $ctaLabel }}
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            @if ($secondaryLabel && $secondaryUrl)
                                <p style="margin:6px 0 0 0; font-size:12px; line-height:1.6; color:#5A6660;">
                                    Atau cek cepat tanpa login:
                                    <a href="{{ $secondaryUrl }}" target="_blank" rel="noopener" style="color:#0F766E; font-weight:600; text-decoration:underline;">
                                        {{ $secondaryLabel }}
                                    </a>
                                </p>
                            @endif
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#F8FAF9; border-top:1px solid #E8ECEA; padding:16px 28px;">
                            <p style="margin:0 0 4px 0; font-size:11px; line-height:1.5; color:#6B7771;">
                                Email ini dikirim otomatis oleh sistem <strong>{{ config('app.name', 'LapangIn') }}</strong>. Mohon tidak membalas langsung pesan ini.
                            </p>
                            <p style="margin:0; font-size:11px; line-height:1.5; color:#8A9690;">
                                &copy; {{ date('Y') }} {{ config('app.name', 'LapangIn') }} &middot; Sistem Informasi Booking Lapangan Olahraga
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
