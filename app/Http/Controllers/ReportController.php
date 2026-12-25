<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReportFilterRequest;
use App\Models\Region;
use App\Services\ReportQueryService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected ReportQueryService $reportQueryService
    ) {}

    public function index(ReportFilterRequest $request): View
    {
        Gate::authorize('reports.view');

        $validated = $request->validated();
        $tab = $validated['tab'];
        $mode = $validated['mode'] ?? 'daily';
        $year = (int) $validated['year'];
        $dateFrom = $validated['date_from'];
        $dateTo = $validated['date_to'];
        $receivablesScope = $validated['receivables_scope'];
        $period = $validated['period'] ?: now('Asia/Jakarta')->format('Y-m');
        $regionId = isset($validated['region_id']) ? (int) $validated['region_id'] : null;
        $status = $validated['status'] ?? 'OPEN';

        $regions = Region::orderBy('name')->get();

        // Execute ONLY the active tab's queries
        $receiptsSummary = null;
        $monthlyRecap = collect();
        $dailyRecap = collect();
        $regionRecap = collect();
        $receivablesReport = null;
        $collectionSummary = null;
        $collectionRows = null;

        if ($tab === 'receipts') {
            if ($mode === 'monthly') {
                $receiptsSummary = $this->reportQueryService->getReceiptsSummary("{$year}-01-01", "{$year}-12-31", $regionId);
                $monthlyRecap = $this->reportQueryService->getMonthlyRecap($year, $regionId);
            } elseif ($mode === 'region') {
                $receiptsSummary = $this->reportQueryService->getReceiptsSummary($dateFrom, $dateTo, $regionId);
                $regionRecap = $this->reportQueryService->getRegionRecap(
                    Carbon::parse($dateFrom, 'Asia/Jakarta'),
                    Carbon::parse($dateTo, 'Asia/Jakarta'),
                    $regionId
                );
            } else {
                $receiptsSummary = $this->reportQueryService->getReceiptsSummary($dateFrom, $dateTo, $regionId);
                $dailyRecap = $this->reportQueryService->getDailyRecap($dateFrom, $dateTo, $regionId);
            }
        } elseif ($tab === 'receivables') {
            $targetPeriod = $receivablesScope === 'period' ? $period : null;
            $receivablesReport = $this->reportQueryService->getReceivablesReport($targetPeriod, $regionId);
        } elseif ($tab === 'collection') {
            $collectionSummary = $this->reportQueryService->getCollectionSummary($period, $regionId, $status);
            $collectionRows = $this->reportQueryService
                ->buildCollectionQuery($period, $regionId, $status)
                ->paginate(20)
                ->withQueryString();
        }

        return view('reports.index', compact(
            'tab',
            'mode',
            'year',
            'dateFrom',
            'dateTo',
            'receivablesScope',
            'period',
            'regionId',
            'status',
            'regions',
            'receiptsSummary',
            'monthlyRecap',
            'dailyRecap',
            'regionRecap',
            'receivablesReport',
            'collectionSummary',
            'collectionRows'
        ));
    }
}
