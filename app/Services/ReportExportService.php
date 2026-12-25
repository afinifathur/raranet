<?php

namespace App\Services;

use App\Models\Region;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportService
{
    public const MAX_COLLECTION_PDF_ROWS = 500;

    private const APP_TIMEZONE = 'Asia/Jakarta';

    public function __construct(
        protected ReportQueryService $reportQueryService
    ) {}

    public function streamReceiptsXlsx(
        string $dateFrom,
        string $dateTo,
        ?int $regionId,
        string $regionLabel
    ): StreamedResponse {
        $filename = "raranet-penerimaan-{$dateFrom}-sd-{$dateTo}.xlsx";
        $summary = $this->reportQueryService->getReceiptsSummary($dateFrom, $dateTo, $regionId);
        $query = $this->reportQueryService->buildReceiptsExportQuery($dateFrom, $dateTo, $regionId);
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        return response()->streamDownload(function () use ($dateFrom, $dateTo, $regionLabel, $printedAt, $summary, $query): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['LAPORAN PENERIMAAN KAS & TRANSFER — RARA.NET']));
            $writer->addRow(Row::fromValues(['Periode Bayar', "{$dateFrom} s/d {$dateTo}", 'Wilayah', $this->sanitizeCell($regionLabel), 'Waktu Cetak', $printedAt]));
            $writer->addRow(Row::fromValues(['Total Penerimaan', $summary['total'], 'Tunai', $summary['cash'], 'Transfer', $summary['transfer'], 'Jumlah Transaksi', $summary['transactions']]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['No', 'Waktu Bayar', 'Kode Pelanggan', 'Nama Pelanggan', 'Wilayah', 'Periode Tagihan', 'Metode', 'Nominal', 'Dicatat Oleh', 'Catatan']));

            $no = 1;
            $query->chunk(500, function ($rows) use ($writer, &$no): void {
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues([
                        $no++,
                        Carbon::parse($row->paid_at, self::APP_TIMEZONE)->format('d/m/Y H:i'),
                        $this->sanitizeCell($row->customer_code),
                        $this->sanitizeCell($row->customer_name),
                        $this->sanitizeCell($row->region_name),
                        Carbon::parse($row->billing_period, self::APP_TIMEZONE)->translatedFormat('F Y'),
                        $this->sanitizeCell($row->method),
                        (float) $row->amount,
                        $this->sanitizeCell($row->recorder_name),
                        $this->sanitizeCell($row->notes ?? ''),
                    ]));
                }
            });

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function streamReceivablesXlsx(
        ?string $period,
        ?int $regionId,
        string $regionLabel
    ): StreamedResponse {
        $periodLabel = $period ?: 'semua-periode';
        $filename = "raranet-piutang-{$periodLabel}.xlsx";
        $report = $this->reportQueryService->getReceivablesReport($period, $regionId);
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        return response()->streamDownload(function () use ($period, $regionLabel, $printedAt, $report): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['LAPORAN PIUTANG TAGIHAN — RARA.NET']));
            $writer->addRow(Row::fromValues(['Cakupan Periode', $period ?: 'Semua Periode', 'Wilayah', $this->sanitizeCell($regionLabel), 'Waktu Cetak', $printedAt]));
            $writer->addRow(Row::fromValues([
                'Total Tagihan', $report['kpi']['total_amount_due'],
                'Sudah Dibayar', $report['kpi']['total_paid'],
                'Sisa Piutang', $report['kpi']['total_outstanding'],
                'Belum Lunas', $report['kpi']['unpaid_count'],
                'Terlambat', $report['kpi']['overdue_count'],
            ]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['REKAP PIUTANG PER WILAYAH']));
            $writer->addRow(Row::fromValues(['Wilayah', 'Total Invoice', 'Belum Lunas', 'Terlambat', 'Total Tagihan', 'Sudah Dibayar', 'Sisa Piutang']));

            foreach ($report['by_region'] as $reg) {
                $writer->addRow(Row::fromValues([
                    $this->sanitizeCell($reg->region_name),
                    (int) $reg->total_invoices,
                    (int) $reg->unpaid_count,
                    (int) $reg->overdue_count,
                    (float) $reg->total_amount_due,
                    (float) $reg->total_paid,
                    (float) $reg->total_outstanding,
                ]));
            }

            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues(['REKAP PIUTANG PER PERIODE INVOICE']));
            $writer->addRow(Row::fromValues(['Periode Invoice', 'Total Invoice', 'Belum Lunas', 'Terlambat', 'Total Tagihan', 'Sudah Dibayar', 'Sisa Piutang']));

            foreach ($report['by_period'] as $per) {
                $writer->addRow(Row::fromValues([
                    Carbon::parse($per->billing_period, self::APP_TIMEZONE)->translatedFormat('F Y'),
                    (int) $per->total_invoices,
                    (int) $per->unpaid_count,
                    (int) $per->overdue_count,
                    (float) $per->total_amount_due,
                    (float) $per->total_paid,
                    (float) $per->total_outstanding,
                ]));
            }

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function streamCollectionXlsx(
        ?string $period,
        ?int $regionId,
        string $status,
        string $regionLabel
    ): StreamedResponse {
        $periodLabel = $period ?: 'semua-periode';
        $filename = "raranet-daftar-penagihan-{$periodLabel}.xlsx";
        $summary = $this->reportQueryService->getCollectionSummary($period, $regionId, $status);
        $query = $this->reportQueryService->buildCollectionQuery($period, $regionId, $status);
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        return response()->streamDownload(function () use ($period, $regionLabel, $status, $printedAt, $summary, $query): void {
            $writer = new Writer;
            $writer->openToFile('php://output');

            $writer->addRow(Row::fromValues(['DAFTAR PENAGIHAN LAPANGAN — RARA.NET']));
            $writer->addRow(Row::fromValues(['Periode Invoice', $period ?: 'Semua Periode', 'Wilayah', $this->sanitizeCell($regionLabel), 'Status', $status, 'Waktu Cetak', $printedAt]));
            $writer->addRow(Row::fromValues(['Jumlah Pelanggan', $summary['customer_count'], 'Jumlah Tagihan', $summary['invoice_count'], 'Total Sisa Tagihan', $summary['total_outstanding']]));
            $writer->addRow(Row::fromValues([]));
            $writer->addRow(Row::fromValues([
                'No', 'Kode Pelanggan', 'Nama Pelanggan', 'Alamat', 'No. HP', 'Wilayah', 'Paket',
                'Periode Invoice', 'Nominal Tagihan', 'Sudah Dibayar', 'Sisa Tagihan', 'Jatuh Tempo', 'Status',
            ]));

            $no = 1;
            $query->chunk(500, function ($rows) use ($writer, &$no): void {
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValues([
                        $no++,
                        $this->sanitizeCell($row->customer_code),
                        $this->sanitizeCell($row->customer_name),
                        $this->sanitizeCell($row->customer_address ?: '-'),
                        $this->sanitizeCell($row->customer_phone ?: '-'),
                        $this->sanitizeCell($row->region_name),
                        $this->sanitizeCell($row->package_name),
                        Carbon::parse($row->billing_period, self::APP_TIMEZONE)->translatedFormat('M Y'),
                        (float) $row->amount_due,
                        (float) $row->paid_amount,
                        (float) $row->remaining_amount,
                        Carbon::parse($row->due_date, self::APP_TIMEZONE)->format('d/m/Y'),
                        $this->sanitizeCell($row->effective_status),
                    ]));
                }
            });

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function streamReceiptsPdf(
        string $dateFrom,
        string $dateTo,
        ?int $regionId,
        string $regionLabel
    ): StreamedResponse {
        $summary = $this->reportQueryService->getReceiptsSummary($dateFrom, $dateTo, $regionId);
        $dailyRecap = $this->reportQueryService->getDailyRecap($dateFrom, $dateTo, $regionId);
        $regionRecap = $this->reportQueryService->getRegionRecap(
            Carbon::parse($dateFrom, self::APP_TIMEZONE),
            Carbon::parse($dateTo, self::APP_TIMEZONE),
            $regionId
        );
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        $pdf = Pdf::loadView('reports.pdf.receipts', compact(
            'dateFrom',
            'dateTo',
            'regionLabel',
            'printedAt',
            'summary',
            'dailyRecap',
            'regionRecap'
        ))->setPaper('a4', 'portrait');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            "raranet-laporan-penerimaan-{$dateFrom}-sd-{$dateTo}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function streamReceivablesPdf(
        ?string $period,
        ?int $regionId,
        string $regionLabel
    ): StreamedResponse {
        $report = $this->reportQueryService->getReceivablesReport($period, $regionId);
        $periodLabel = $period
            ? Carbon::createFromFormat('Y-m', $period, self::APP_TIMEZONE)->translatedFormat('F Y')
            : 'Semua Periode';
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        $pdf = Pdf::loadView('reports.pdf.receivables', compact(
            'periodLabel',
            'regionLabel',
            'printedAt',
            'report'
        ))->setPaper('a4', 'portrait');

        $slug = $period ?: 'semua-periode';

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            "raranet-laporan-piutang-{$slug}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function streamCollectionPdf(
        string $period,
        int $regionId,
        string $status,
        string $regionLabel
    ): StreamedResponse {
        $summary = $this->reportQueryService->getCollectionSummary($period, $regionId, $status);
        $rows = $this->reportQueryService->buildCollectionQuery($period, $regionId, $status)
            ->limit(self::MAX_COLLECTION_PDF_ROWS)
            ->get();

        $periodLabel = Carbon::createFromFormat('Y-m', $period, self::APP_TIMEZONE)->translatedFormat('F Y');
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        $pdf = Pdf::loadView('reports.pdf.collection', compact(
            'periodLabel',
            'regionLabel',
            'status',
            'printedAt',
            'summary',
            'rows'
        ))->setPaper('a4', 'landscape');

        return response()->streamDownload(
            static function () use ($pdf): void {
                echo $pdf->output();
            },
            "raranet-daftar-penagihan-{$period}-wilayah-{$regionId}.pdf",
            ['Content-Type' => 'application/pdf']
        );
    }

    public function resolveRegionLabel(?int $regionId): string
    {
        if ($regionId === null) {
            return 'Semua Wilayah';
        }

        return Region::find($regionId)?->name ?? 'Semua Wilayah';
    }

    /**
     * Prevent Excel/CSV formula injection on string cells.
     */
    public function sanitizeCell(mixed $value): mixed
    {
        if (! is_string($value) || $value === '') {
            return $value;
        }

        if (preg_match('/^[=+\-@\t\r]/', $value) === 1) {
            return "'".$value;
        }

        return $value;
    }
}
