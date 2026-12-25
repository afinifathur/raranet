<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Penerimaan — Rara.Net</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { font-size: 9px; color: #475569; margin-bottom: 12px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 12px; font-weight: bold; margin-top: 2px; }
        h2 { font-size: 11px; margin: 12px 0 6px; }
        table.data { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 5px 6px; }
        table.data th { background: #f1f5f9; font-size: 9px; text-align: left; }
        .right { text-align: right; }
        .center { text-align: center; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
    </style>
</head>
<body>
    <h1>LAPORAN PENERIMAAN KAS &amp; TRANSFER — RARA.NET</h1>
    <div class="meta">
        Periode Bayar: <strong>{{ $dateFrom }} s/d {{ $dateTo }}</strong> |
        Wilayah: <strong>{{ $regionLabel }}</strong> |
        Waktu Cetak: <strong>{{ $printedAt }}</strong>
    </div>

    <table class="kpi-table">
        <tr>
            <td><div class="kpi-label">Total Penerimaan</div><div class="kpi-val">Rp {{ number_format($summary['total'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Tunai (Cash)</div><div class="kpi-val">Rp {{ number_format($summary['cash'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Transfer Bank</div><div class="kpi-val">Rp {{ number_format($summary['transfer'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Jumlah Transaksi</div><div class="kpi-val">{{ $summary['transactions'] }}</div></td>
        </tr>
    </table>

    <h2>Rekap Per Wilayah</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Wilayah</th>
                <th class="center">Transaksi</th>
                <th class="right">Tunai</th>
                <th class="right">Transfer</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($regionRecap as $reg)
                <tr>
                    <td>{{ $reg->region_name }}</td>
                    <td class="center">{{ $reg->total_payments }}</td>
                    <td class="right">Rp {{ number_format($reg->cash, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($reg->transfer, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format($reg->total, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" class="center">Tidak ada data transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rekap Harian</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Tanggal</th>
                <th class="center">Transaksi</th>
                <th class="right">Tunai</th>
                <th class="right">Transfer</th>
                <th class="right">Total</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($dailyRecap as $d)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($d->date)->format('d/m/Y') }}</td>
                    <td class="center">{{ $d->total_transactions }}</td>
                    <td class="right">Rp {{ number_format($d->cash, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($d->transfer, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format($d->total, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="5" class="center">Tidak ada data transaksi.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
