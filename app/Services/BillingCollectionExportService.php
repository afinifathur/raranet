<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Models\Region;
use Carbon\Carbon;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Entity\Style\Border;
use OpenSpout\Common\Entity\Style\BorderName;
use OpenSpout\Common\Entity\Style\BorderPart;
use OpenSpout\Common\Entity\Style\BorderStyle;
use OpenSpout\Common\Entity\Style\BorderWidth;
use OpenSpout\Common\Entity\Style\CellAlignment;
use OpenSpout\Common\Entity\Style\CellVerticalAlignment;
use OpenSpout\Common\Entity\Style\Color;
use OpenSpout\Common\Entity\Style\Style;
use OpenSpout\Writer\XLSX\Options;
use OpenSpout\Writer\XLSX\Options\PageMargin;
use OpenSpout\Writer\XLSX\Options\PageOrientation;
use OpenSpout\Writer\XLSX\Options\PageSetup;
use OpenSpout\Writer\XLSX\Options\PaperSize;
use OpenSpout\Writer\XLSX\Writer;
use Symfony\Component\HttpFoundation\StreamedResponse;

class BillingCollectionExportService
{
    private const APP_TIMEZONE = 'Asia/Jakarta';

    public function buildQuery(
        string $periodString,
        ?int $regionId = null,
        ?string $status = null,
        ?string $search = null
    ): Builder {
        $today = Carbon::today(self::APP_TIMEZONE)->toDateString();

        $paymentTotals = DB::table('payments')
            ->selectRaw('billing_id, COALESCE(SUM(amount), 0) as paid_amount')
            ->groupBy('billing_id');

        $query = DB::table('billings')
            ->leftJoinSub($paymentTotals, 'pt', 'pt.billing_id', '=', 'billings.id')
            ->join('customers', 'billings.customer_id', '=', 'customers.id')
            ->join('regions', 'customers.region_id', '=', 'regions.id')
            ->join('packages', 'customers.package_id', '=', 'packages.id')
            ->whereDate('billings.billing_period', $periodString)
            ->where('billings.status', '!=', BillingStatus::PAID->value)
            ->whereRaw('(billings.amount_due - COALESCE(pt.paid_amount, 0)) > 0')
            ->select([
                'billings.id',
                'customers.name as customer_name',
                'regions.name as region_name',
                'packages.name as package_name',
                'billings.due_date',
            ]);

        if ($regionId !== null) {
            $query->where('customers.region_id', $regionId);
        }

        if (! empty($search)) {
            $query->where(function (Builder $q) use ($search): void {
                $q->where('customers.name', 'like', "%{$search}%")
                    ->orWhere('customers.phone', 'like', "%{$search}%")
                    ->orWhere('customers.customer_code', 'like', "%{$search}%");
            });
        }

        if ($status === 'OVERDUE') {
            $query->whereDate('billings.due_date', '<', $today);
        } elseif ($status === BillingStatus::UNPAID->value || $status === BillingStatus::PARTIAL->value || $status === BillingStatus::PAID->value) {
            $query->where('billings.status', $status);
        }

        return $query->orderBy('regions.name')
            ->orderBy('billings.due_date')
            ->orderBy('customers.name')
            ->orderBy('billings.id');
    }

    public function streamXlsx(
        Carbon $targetPeriod,
        ?int $regionId = null,
        ?string $status = null,
        ?string $search = null
    ): StreamedResponse {
        $periodString = $targetPeriod->toDateString();
        $periodSlug = $targetPeriod->format('Y-m');
        $periodLabel = $targetPeriod->translatedFormat('F Y');
        $regionLabel = $regionId !== null ? (Region::find($regionId)?->name ?? 'Semua Wilayah') : 'Semua Wilayah';
        $statusLabel = ! empty($status) ? $status : 'Belum Lunas (Semua)';
        $printedAt = Carbon::now(self::APP_TIMEZONE)->format('d/m/Y H:i').' WIB';

        $filename = "raranet-daftar-penagihan-{$periodSlug}.xlsx";
        $query = $this->buildQuery($periodString, $regionId, $status, $search);

        return response()->streamDownload(function () use ($periodLabel, $regionLabel, $statusLabel, $printedAt, $query): void {
            $options = new Options(
                pageMargin: new PageMargin(top: 0.4, right: 0.35, bottom: 0.4, left: 0.35),
                pageSetup: new PageSetup(
                    pageOrientation: PageOrientation::LANDSCAPE,
                    paperSize: PaperSize::A4,
                    fitToHeight: 0,
                    fitToWidth: 1,
                ),
            );
            $options->mergeCells(0, 1, 6, 1);

            $writer = new Writer($options);
            $writer->openToFile('php://output');

            $sheet = $writer->getCurrentSheet();
            $sheet->setName('Daftar Penagihan');
            $sheet->setColumnWidth(6, 1);   // No.
            $sheet->setColumnWidth(28, 2);  // Nama Pelanggan
            $sheet->setColumnWidth(18, 3);  // Wilayah
            $sheet->setColumnWidth(20, 4);  // Paket
            $sheet->setColumnWidth(19, 5);  // Tanggal Jatuh Tempo
            $sheet->setColumnWidth(22, 6);  // Tanggal Bayar (lebar untuk tulisan tangan)
            $sheet->setColumnWidth(16, 7);  // Lunas? (lebar untuk checklist manual)
            $sheet->setPrintTitleRows('6:6');

            $tableBorder = new Border(
                new BorderPart(BorderName::TOP, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::RIGHT, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::BOTTOM, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
                new BorderPart(BorderName::LEFT, '94A3B8', BorderWidth::THIN, BorderStyle::SOLID),
            );

            $titleStyle = new Style(fontBold: true, fontSize: 13, fontColor: '0F172A');
            $metaStyle = new Style(fontSize: 10, fontColor: '334155');
            $headerStyle = new Style(
                fontBold: true,
                fontSize: 10,
                fontColor: Color::WHITE,
                cellAlignment: CellAlignment::CENTER,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                border: $tableBorder,
                backgroundColor: '1E3A5F',
            );
            $cellStyle = new Style(
                fontSize: 10,
                cellVerticalAlignment: CellVerticalAlignment::CENTER,
                shouldWrapText: true,
                border: $tableBorder,
            );
            $centerCellStyle = $cellStyle->withCellAlignment(CellAlignment::CENTER);

            // Row 1-5: Judul, filter, dan ruang identitas petugas lapangan
            $writer->addRow(Row::fromValuesWithStyle(["DAFTAR PENAGIHAN LAPANGAN — RARA.NET ({$periodLabel})"], $titleStyle));
            $writer->addRow(Row::fromValuesWithStyle([
                'Periode', $periodLabel,
                'Wilayah', $this->sanitizeCell($regionLabel),
                'Status', $this->sanitizeCell($statusLabel),
            ], $metaStyle));
            $writer->addRow(Row::fromValuesWithStyle([
                'Petugas Penagihan', '__________________________',
                'Tanggal Pelaksanaan', '____ / ____ / 20____',
                'Waktu Cetak', $printedAt,
            ], $metaStyle));
            $writer->addRow(Row::fromValuesWithStyle([
                'Paraf Petugas', '______________',
                'Catatan Umum', '________________________________________',
            ], $metaStyle));
            $writer->addRow(Row::fromValues([]));

            // Row 6: Table Header (exact 7 columns)
            $writer->addRow(Row::fromValuesWithStyle([
                'No.',
                'Nama Pelanggan',
                'Wilayah',
                'Paket',
                'Tanggal Jatuh Tempo',
                'Tanggal Bayar',
                'Lunas?',
            ], $headerStyle, 22));

            $no = 1;
            $query->chunk(500, function ($rows) use ($writer, $cellStyle, $centerCellStyle, &$no): void {
                foreach ($rows as $row) {
                    $writer->addRow(Row::fromValuesWithStyles([
                        $no++,
                        $this->sanitizeCell($row->customer_name),
                        $this->sanitizeCell($row->region_name),
                        $this->sanitizeCell($row->package_name),
                        Carbon::parse($row->due_date, self::APP_TIMEZONE)->format('d/m/Y'),
                        '',
                        '',
                    ], [
                        0 => $centerCellStyle,
                        1 => $cellStyle,
                        2 => $cellStyle,
                        3 => $cellStyle,
                        4 => $centerCellStyle,
                        5 => $centerCellStyle,
                        6 => $centerCellStyle,
                    ]));
                }
            });

            $writer->close();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function sanitizeCell(mixed $value): mixed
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
