<?php

namespace App\Http\Controllers;

use App\Services\ReportQueryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ReportController extends Controller
{
    public function __construct(
        protected ReportQueryService $reportQueryService
    ) {}

    public function index(Request $request): View
    {
        $tab = $request->query('tab', 'monthly'); // monthly, daily, region

        $year = (int) $request->query('year', now()->year);
        $dailyStart = $request->query('daily_start', now()->startOfMonth()->toDateString());
        $dailyEnd = $request->query('daily_end', now()->endOfMonth()->toDateString());
        $regionStart = $request->query('region_start', now()->startOfMonth()->toDateString());
        $regionEnd = $request->query('region_end', now()->endOfMonth()->toDateString());

        $monthlyRecap = $this->reportQueryService->getMonthlyRecap($year);
        $dailyRecap = $this->reportQueryService->getDailyRecap($dailyStart, $dailyEnd);
        $regionRecap = $this->reportQueryService->getRegionRecap(
            Carbon::parse($regionStart),
            Carbon::parse($regionEnd)
        );

        return view('reports.index', compact(
            'tab',
            'year',
            'dailyStart',
            'dailyEnd',
            'regionStart',
            'regionEnd',
            'monthlyRecap',
            'dailyRecap',
            'regionRecap'
        ));
    }
}
