<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Bukti Booking {{ $booking->kode_booking }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 11px;
            line-height: 1.5;
            color: #111814;
            margin: 0;
            padding: 24px 28px;
        }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
        .muted { color: #5A655E; }
        .right { text-align: right; }
        .center { text-align: center; }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0F766E;
            padding-bottom: 14px;
            margin-bottom: 18px;
        }
        .brand {
            font-size: 18px;
            font-weight: bold;
            color: #111814;
            letter-spacing: -0.3px;
        }
        .brand-sub {
            font-size: 10px;
            color: #5A655E;
            margin-top: 2px;
        }
        .doc-title {
            font-size: 13px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.8px;
            color: #0F766E;
        }
        .badge {
            display: inline-block;
            padding: 3px 9px;
            border-radius: 4px;
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            background: #E6F4F1;
            color: #0F766E;
            border: 1px solid #B7E2D9;
            margin-top: 4px;
        }
        .section-title {
            font-size: 10px;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 0.7px;
            color: #5A655E;
            margin: 16px 0 8px;
        }
        .info-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 12px;
        }
        .info-table td {
            vertical-align: top;
            padding: 8px 10px;
            border: 1px solid #E4E7E2;
            background: #F8F9F7;
        }
        .info-label {
            font-size: 9px;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: #5A655E;
            margin-bottom: 3px;
        }
        .info-value {
            font-size: 11px;
            font-weight: bold;
            color: #111814;
        }
        .grid-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 4px;
        }
        .grid-table th {
            background: #111814;
            color: #FFFFFF;
            font-size: 10px;
            font-weight: bold;
            text-align: left;
            padding: 7px 10px;
            border: 1px solid #111814;
        }
        .grid-table th.right { text-align: right; }
        .grid-table td {
            padding: 7px 10px;
            border: 1px solid #E4E7E2;
            font-size: 10.5px;
        }
        .summary-table {
            width: 48%;
            margin-left: 52%;
            margin-top: 14px;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 5px 8px;
            border-bottom: 1px solid #E4E7E2;
        }
        .summary-total td {
            font-size: 12px;
            font-weight: bold;
            border-top: 2px solid #111814;
            border-bottom: 2px solid #111814;
            background: #F8F9F7;
            padding: 8px;
        }
        .footer-note {
            margin-top: 26px;
            padding-top: 12px;
            border-top: 1px dashed #CBD2CD;
            font-size: 9.5px;
            color: #5A655E;
        }
    </style>
</head>
<body>
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
        $firstDetail = $booking->detailBookings->first();
        $lapangan = $firstDetail?->lapangan;
        $pembayaran = $booking->pembayaran;
        $sisaTagihan = $pembayaran && $pembayaran->jenis_bayar === 'dp'
            ? max(0, (float) $booking->total_bayar - (float) $pembayaran->jumlah_bayar)
            : 0;
    @endphp

    <table class="header-table">
        <tr>
            <td>
                <div class="brand">LapangIn</div>
                <div class="brand-sub">Sistem Informasi Booking Lapangan Olahraga</div>
            </td>
            <td class="right">
                <div class="doc-title">Bukti Booking Resmi</div>
                <div class="mono" style="font-size: 13px; font-weight: bold; margin-top: 2px;">{{ $booking->kode_booking }}</div>
                <div class="badge">{{ strtoupper(str_replace('_', ' ', $booking->status_booking)) }}</div>
            </td>
        </tr>
    </table>

    <table class="info-table">
        <tr>
            <td style="width: 50%;">
                <div class="info-label">Data Pemesan (Member)</div>
                <div class="info-value">{{ $booking->member?->nama ?? '-' }}</div>
                <div class="muted" style="margin-top: 2px;">{{ $booking->member?->email ?? '-' }}</div>
                @if ($booking->member?->no_telp)
                    <div class="muted mono">{{ $booking->member->no_telp }}</div>
                @endif
            </td>
            <td style="width: 50%;">
                <div class="info-label">Lapangan &amp; Lokasi</div>
                <div class="info-value">{{ $lapangan?->nama_lapangan ?? '-' }}</div>
                <div class="muted" style="margin-top: 2px;">
                    {{ $lapangan?->kategori?->nama_kategori ?? 'Olahraga' }} · {{ $lapangan?->lokasi ?? '-' }}
                </div>
                <div class="muted" style="margin-top: 2px;">
                    Tanggal pesan: {{ $booking->tanggal_booking?->translatedFormat('d F Y') ?? '-' }}
                </div>
            </td>
        </tr>
    </table>

    <div class="section-title">Rincian Jadwal Bermain</div>
    <table class="grid-table">
        <thead>
            <tr>
                <th style="width: 6%;">No</th>
                <th style="width: 30%;">Tanggal Main</th>
                <th style="width: 26%;">Sesi Jam</th>
                <th style="width: 14%;">Durasi</th>
                <th class="right" style="width: 24%;">Subtotal</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($booking->detailBookings->sortBy('jam_mulai')->values() as $idx => $detail)
                <tr>
                    <td class="center mono">{{ $idx + 1 }}</td>
                    <td>{{ $detail->tanggal_main->translatedFormat('l, d F Y') }}</td>
                    <td class="mono">{{ substr((string) $detail->jam_mulai, 0, 5) }} – {{ substr((string) $detail->jam_selesai, 0, 5) }} WIB</td>
                    <td>{{ $detail->durasi_jam }} jam</td>
                    <td class="right mono">{{ $rp($detail->subtotal) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>

    <table class="summary-table">
        <tr>
            <td class="muted">Subtotal Biaya</td>
            <td class="right mono">{{ $rp($booking->total_biaya) }}</td>
        </tr>
        @if ((float) $booking->potongan_diskon > 0)
            <tr>
                <td class="muted">Diskon Promo {{ $booking->promo ? '(' . $booking->promo->kode_promo . ')' : '' }}</td>
                <td class="right mono" style="color: #0F766E;">-{{ $rp($booking->potongan_diskon) }}</td>
            </tr>
        @endif
        <tr class="summary-total">
            <td>Total Tagihan</td>
            <td class="right mono">{{ $rp($booking->total_bayar) }}</td>
        </tr>
        @if ($pembayaran)
            <tr>
                <td class="muted">Metode Pembayaran</td>
                <td class="right">{{ $pembayaran->metode?->nama_metode ?? '-' }} ({{ strtoupper($pembayaran->jenis_bayar) }})</td>
            </tr>
            <tr>
                <td class="muted">Sudah Ditransfer</td>
                <td class="right mono" style="font-weight: bold;">{{ $rp($pembayaran->jumlah_bayar) }}</td>
            </tr>
            @if ($sisaTagihan > 0)
                <tr>
                    <td class="muted">Sisa Pelunasan di Lokasi</td>
                    <td class="right mono" style="font-weight: bold; color: #B45309;">{{ $rp($sisaTagihan) }}</td>
                </tr>
            @endif
        @endif
    </table>

    <div class="footer-note">
        <strong>Catatan Kedatangan:</strong> Tunjukkan bukti booking ini beserta kode <span class="mono">{{ $booking->kode_booking }}</span>
        kepada petugas resepsionis maksimal 15 menit sebelum sesi dimulai.
        @if ($pembayaran?->admin)
            <br>Diverifikasi oleh: {{ $pembayaran->admin->nama }} · Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} WIB.
        @else
            <br>Dicetak pada {{ now()->translatedFormat('d F Y H:i') }} WIB.
        @endif
    </div>
</body>
</html>
