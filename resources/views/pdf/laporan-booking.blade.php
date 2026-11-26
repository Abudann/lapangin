<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Transaksi Booking {{ $filters['dari'] }} s.d. {{ $filters['sampai'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9.5px;
            line-height: 1.4;
            color: #111814;
            margin: 0;
            padding: 18px 22px;
        }
        .mono { font-family: "DejaVu Sans Mono", monospace; }
        .muted { color: #5A655E; }
        .right { text-align: right; }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0F766E;
            padding-bottom: 10px;
            margin-bottom: 14px;
        }
        .brand {
            font-size: 16px;
            font-weight: bold;
        }
        .kpi-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 14px;
        }
        .kpi-table td {
            width: 25%;
            padding: 8px 10px;
            border: 1px solid #E4E7E2;
            background: #F8F9F7;
        }
        .kpi-label {
            font-size: 8.5px;
            text-transform: uppercase;
            color: #5A655E;
            letter-spacing: 0.5px;
        }
        .kpi-val {
            font-size: 12px;
            font-weight: bold;
            margin-top: 2px;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
        }
        .data-table th {
            background: #111814;
            color: #FFFFFF;
            padding: 6px 7px;
            text-align: left;
            font-size: 9px;
            border: 1px solid #111814;
        }
        .data-table th.right { text-align: right; }
        .data-table td {
            padding: 6px 7px;
            border: 1px solid #E4E7E2;
            vertical-align: top;
        }
        .data-table tr:nth-child(even) td {
            background: #FAFBFA;
        }
        .footer {
            margin-top: 14px;
            font-size: 8.5px;
            color: #5A655E;
        }
    </style>
</head>
<body>
    @php
        $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.');
    @endphp

    <table class="header-table">
        <tr>
            <td>
                <div class="brand">LapangIn — Laporan Transaksi Booking</div>
                <div class="muted">
                    Periode: <span class="mono">{{ $filters['dari'] }}</span> s.d. <span class="mono">{{ $filters['sampai'] }}</span>
                    · Filter Status: <strong>{{ strtoupper($filters['status']) }}</strong>
                </div>
            </td>
            <td class="right muted">
                Dicetak: {{ now()->translatedFormat('d F Y H:i') }} WIB
            </td>
        </tr>
    </table>

    <table class="kpi-table">
        <tr>
            <td>
                <div class="kpi-label">Total Data</div>
                <div class="kpi-val mono">{{ $summary['total_transaksi'] }} booking</div>
            </td>
            <td>
                <div class="kpi-label">Terkonfirmasi / Selesai</div>
                <div class="kpi-val mono">{{ $summary['total_valid'] }} transaksi</div>
            </td>
            <td>
                <div class="kpi-label">Total Omzet Valid</div>
                <div class="kpi-val mono" style="color: #0F766E;">{{ $rp($summary['total_omzet']) }}</div>
            </td>
            <td>
                <div class="kpi-label">Dana Masuk Terverifikasi</div>
                <div class="kpi-val mono">{{ $rp($summary['total_terbayar']) }}</div>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 13%;">Kode</th>
                <th style="width: 10%;">Tgl Pesan</th>
                <th style="width: 15%;">Member</th>
                <th style="width: 15%;">Lapangan</th>
                <th style="width: 19%;">Jadwal Main</th>
                <th class="right" style="width: 10%;">Total Bayar</th>
                <th class="right" style="width: 9%;">Transfer</th>
                <th style="width: 9%;">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($bookings as $booking)
                @php
                    $first = $booking->detailBookings->first();
                    $jadwal = $booking->detailBookings
                        ->sortBy('jam_mulai')
                        ->map(fn ($d) => $d->tanggal_main->format('d/m') . ' ' . substr((string) $d->jam_mulai, 0, 5))
                        ->implode(', ');
                @endphp
                <tr>
                    <td class="mono" style="font-weight: bold;">{{ $booking->kode_booking }}</td>
                    <td class="mono">{{ $booking->tanggal_booking?->format('d/m/Y') ?? '-' }}</td>
                    <td>{{ $booking->member?->nama ?? '-' }}</td>
                    <td>{{ $first?->lapangan?->nama_lapangan ?? '-' }}</td>
                    <td class="mono">{{ $jadwal !== '' ? $jadwal : '-' }}</td>
                    <td class="right mono">{{ $rp($booking->total_bayar) }}</td>
                    <td class="right mono">
                        {{ $booking->pembayaran ? $rp($booking->pembayaran->jumlah_bayar) : '-' }}
                    </td>
                    <td>{{ strtoupper(str_replace('_', ' ', $booking->status_booking)) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" style="text-align: center; padding: 18px;" class="muted">
                        Tidak ada data booking pada rentang filter ini.
                    </td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        Total potongan promo diberikan pada daftar di atas: <span class="mono">{{ $rp($summary['total_diskon']) }}</span>.
    </div>
</body>
</html>
