<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Services\ReportExportService;
use App\Services\ReportQueryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportExportController extends Controller
{
    public function __construct(
        protected ReportExportService $exportService,
        protected ReportQueryService $queryService
    ) {}

    public function exportXlsx(ReportFilterRequest $request): StreamedResponse
    {
        Gate::authorize('reports.view');

        $validated = $request->validated();
        $tab = $validated['tab'];
        $regionId = isset($validated['region_id']) ? (int) $validated['region_id'] : null;
        $regionLabel = $this->exportService->resolveRegionLabel($regionId);

        if ($tab === 'receivables') {
            $period = $validated['receivables_scope'] === 'period' ? ($validated['period'] ?: null) : null;

            return $this->exportService->streamReceivablesXlsx($period, $regionId, $regionLabel);
        }

        if ($tab === 'collection') {
            $period = $validated['period'] ?: null;
            $status = $validated['status'] ?? 'OPEN';

            return $this->exportService->streamCollectionXlsx($period, $regionId, $status, $regionLabel);
        }

        [$dateFrom, $dateTo] = $this->resolveReceiptsDateRange($validated);

        return $this->exportService->streamReceiptsXlsx(
            $dateFrom,
            $dateTo,
            $regionId,
            $regionLabel
        );
    }

    public function exportPdf(ReportFilterRequest $request): StreamedResponse|RedirectResponse
    {
        Gate::authorize('reports.view');

        $validated = $request->validated();
        $tab = $validated['tab'];
        $regionId = isset($validated['region_id']) ? (int) $validated['region_id'] : null;
        $regionLabel = $this->exportService->resolveRegionLabel($regionId);

        if ($tab === 'receivables') {
            $period = $validated['receivables_scope'] === 'period' ? ($validated['period'] ?: null) : null;

            return $this->exportService->streamReceivablesPdf($period, $regionId, $regionLabel);
        }

        if ($tab === 'collection') {
            $period = $validated['period'] ?: null;
            $status = $validated['status'] ?? 'OPEN';

            if ($regionId === null || $period === null) {
                return redirect()
                    ->route('reports.index', $request->query())
                    ->with('warning', 'Untuk mencetak PDF daftar penagihan lapangan, pilih Wilayah dan Periode terlebih dahulu (atau gunakan Export XLSX untuk seluruh wilayah).');
            }

            $summary = $this->queryService->getCollectionSummary($period, $regionId, $status);
            if ($summary['invoice_count'] > ReportExportService::MAX_COLLECTION_PDF_ROWS) {
                return redirect()
                    ->route('reports.index', $request->query())
                    ->with('warning', 'Jumlah baris melebihi batas aman cetak PDF ('.ReportExportService::MAX_COLLECTION_PDF_ROWS.' baris). Silakan gunakan filter status atau Export XLSX.');
            }

            return $this->exportService->streamCollectionPdf($period, $regionId, $status, $regionLabel);
        }

        [$dateFrom, $dateTo] = $this->resolveReceiptsDateRange($validated);

        return $this->exportService->streamReceiptsPdf(
            $dateFrom,
            $dateTo,
            $regionId,
            $regionLabel
        );
    }

    /**
     * Resolve receipt export date range: full year when mode=monthly, otherwise custom date_from..date_to.
     *
     * @param  array<string, mixed>  $validated
     * @return array{0: string, 1: string}
     */
    private function resolveReceiptsDateRange(array $validated): array
    {
        if (($validated['mode'] ?? 'daily') === 'monthly') {
            $year = (int) $validated['year'];

            return ["{$year}-01-01", "{$year}-12-31"];
        }

        return [$validated['date_from'], $validated['date_to']];
    }
}
