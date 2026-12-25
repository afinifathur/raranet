<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Daftar Penagihan Lapangan — Rara.Net</title>
    <style>
        @page { margin: 14px 16px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1e293b; }
        h1 { font-size: 14px; margin: 0 0 3px; }
        .meta { font-size: 8.5px; color: #475569; margin-bottom: 8px; }
        table.data { width: 100%; border-collapse: collapse; }
        table.data th, table.data td { border: 1px solid #94a3b8; padding: 4px 5px; vertical-align: top; }
        table.data th { background: #f1f5f9; font-size: 8px; text-transform: uppercase; text-align: left; }
        .right { text-align: right; }
        .center { text-align: center; }
        .blank-col { min-width: 72px; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        tfoot td { background: #f8fafc; font-weight: bold; }
    </style>
</head>
<body>
    <h1>DAFTAR PENAGIHAN LAPANGAN — RARA.NET</h1>
    <div class="meta">
        Periode Invoice: <strong>{{ $periodLabel }}</strong> |
        Wilayah: <strong>{{ $regionLabel }}</strong> |
        Status: <strong>{{ $status }}</strong> |
        Jumlah Pelanggan: <strong>{{ $summary['customer_count'] }}</strong> |
        Total Sisa Tagihan: <strong>Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}</strong> |
        Waktu Cetak: <strong>{{ $printedAt }}</strong>
    </div>

    <table class="data">
        <thead>
            <tr>
                <th class="center" style="width:22px;">No</th>
                <th style="width:55px;">Kode</th>
                <th>Nama Pelanggan</th>
                <th>Alamat</th>
                <th style="width:72px;">No. HP</th>
                <th style="width:65px;">Paket</th>
                <th class="right" style="width:58px;">Tagihan</th>
                <th class="right" style="width:54px;">Dibayar</th>
                <th class="right" style="width:58px;">Sisa</th>
                <th class="center" style="width:48px;">Jatuh Tempo</th>
                <th class="center" style="width:46px;">Status</th>
                <th class="blank-col">Catatan Petugas</th>
                <th class="blank-col">Tanda Terima / Paraf</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($rows as $idx => $row)
                <tr>
                    <td class="center">{{ $idx + 1 }}</td>
                    <td>{{ $row->customer_code }}</td>
                    <td><strong>{{ $row->customer_name }}</strong></td>
                    <td>{{ $row->customer_address ?: '-' }}</td>
                    <td>{{ $row->customer_phone ?: '-' }}</td>
                    <td>{{ $row->package_name }}</td>
                    <td class="right">{{ number_format($row->amount_due, 0, ',', '.') }}</td>
                    <td class="right">{{ number_format($row->paid_amount, 0, ',', '.') }}</td>
                    <td class="right"><strong>{{ number_format($row->remaining_amount, 0, ',', '.') }}</strong></td>
                    <td class="center">{{ \Carbon\Carbon::parse($row->due_date)->format('d/m/Y') }}</td>
                    <td class="center">{{ $row->effective_status }}</td>
                    <td>&nbsp;</td>
                    <td>&nbsp;</td>
                </tr>
            @empty
                <tr>
                    <td colspan="13" class="center">Tidak ada tagihan belum lunas pada filter ini.</td>
                </tr>
            @endforelse
        </tbody>
        <tfoot>
            <tr>
                <td colspan="8" class="right">REKAP ({{ $summary['customer_count'] }} Pelanggan / {{ $summary['invoice_count'] }} Invoice)</td>
                <td class="right">Rp {{ number_format($summary['total_outstanding'], 0, ',', '.') }}</td>
                <td colspan="4"></td>
            </tr>
        </tfoot>
    </table>
</body>
</html>
