<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Laporan Piutang — Rara.Net</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 4px; }
        .meta { font-size: 9px; color: #475569; margin-bottom: 12px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 6px 8px; background: #f8fafc; }
        .kpi-label { font-size: 8px; text-transform: uppercase; color: #64748b; }
        .kpi-val { font-size: 11px; font-weight: bold; margin-top: 2px; }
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
    <h1>LAPORAN PIUTANG TAGIHAN — RARA.NET</h1>
    <div class="meta">
        Cakupan Periode: <strong>{{ $periodLabel }}</strong> |
        Wilayah: <strong>{{ $regionLabel }}</strong> |
        Waktu Cetak: <strong>{{ $printedAt }}</strong>
    </div>

    <table class="kpi-table">
        <tr>
            <td><div class="kpi-label">Total Tagihan</div><div class="kpi-val">Rp {{ number_format($report['kpi']['total_amount_due'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Sudah Dibayar</div><div class="kpi-val">Rp {{ number_format($report['kpi']['total_paid'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Sisa Piutang</div><div class="kpi-val">Rp {{ number_format($report['kpi']['total_outstanding'], 0, ',', '.') }}</div></td>
            <td><div class="kpi-label">Belum Lunas</div><div class="kpi-val">{{ $report['kpi']['unpaid_count'] }}</div></td>
            <td><div class="kpi-label">Terlambat</div><div class="kpi-val">{{ $report['kpi']['overdue_count'] }}</div></td>
        </tr>
    </table>

    <h2>Rekap Piutang Per Wilayah</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Wilayah</th>
                <th class="center">Invoice</th>
                <th class="center">Belum Lunas</th>
                <th class="center">Terlambat</th>
                <th class="right">Total Tagihan</th>
                <th class="right">Sudah Dibayar</th>
                <th class="right">Sisa Piutang</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_region'] as $reg)
                <tr>
                    <td>{{ $reg->region_name }}</td>
                    <td class="center">{{ $reg->total_invoices }}</td>
                    <td class="center">{{ $reg->unpaid_count }}</td>
                    <td class="center">{{ $reg->overdue_count }}</td>
                    <td class="right">Rp {{ number_format($reg->total_amount_due, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($reg->total_paid, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format($reg->total_outstanding, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Tidak ada data piutang.</td></tr>
            @endforelse
        </tbody>
    </table>

    <h2>Rekap Piutang Per Periode Invoice</h2>
    <table class="data">
        <thead>
            <tr>
                <th>Periode Invoice</th>
                <th class="center">Invoice</th>
                <th class="center">Belum Lunas</th>
                <th class="center">Terlambat</th>
                <th class="right">Total Tagihan</th>
                <th class="right">Sudah Dibayar</th>
                <th class="right">Sisa Piutang</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($report['by_period'] as $per)
                <tr>
                    <td>{{ \Carbon\Carbon::parse($per->billing_period)->translatedFormat('F Y') }}</td>
                    <td class="center">{{ $per->total_invoices }}</td>
                    <td class="center">{{ $per->unpaid_count }}</td>
                    <td class="center">{{ $per->overdue_count }}</td>
                    <td class="right">Rp {{ number_format($per->total_amount_due, 0, ',', '.') }}</td>
                    <td class="right">Rp {{ number_format($per->total_paid, 0, ',', '.') }}</td>
                    <td class="right"><strong>Rp {{ number_format($per->total_outstanding, 0, ',', '.') }}</strong></td>
                </tr>
            @empty
                <tr><td colspan="7" class="center">Tidak ada data piutang.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
