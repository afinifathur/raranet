<?php

namespace App\Http\Controllers;

use App\Enums\BillingStatus;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\Region;
use App\Services\DashboardQueryService;
use App\Services\ReportQueryService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __construct(
        protected DashboardQueryService $dashboardQueryService,
        protected ReportQueryService $reportQueryService
    ) {}

    public function index(Request $request): View
    {
        $periodInput = $request->query('period', now()->format('Y-m'));
        $targetPeriod = Carbon::parse($periodInput)->startOfMonth();

        $metrics = $this->dashboardQueryService->getMetrics($targetPeriod);

        // 6-month revenue chart data (anchored to startOfMonth to avoid day 29-31 overflow)
        $chartData = [];
        $anchorMonth = now()->startOfMonth();
        for ($i = 5; $i >= 0; $i--) {
            $month = $anchorMonth->copy()->subMonths($i);
            $start = $month->copy()->startOfMonth();
            $end = $month->copy()->endOfMonth();

            $cash = (float) Payment::whereBetween('paid_at', [$start, $end])
                ->where('method', 'CASH')
                ->sum('amount');
            $transfer = (float) Payment::whereBetween('paid_at', [$start, $end])
                ->where('method', 'TRANSFER')
                ->sum('amount');

            $chartData[] = [
                'label' => $month->translatedFormat('M Y'),
                'cash' => $cash,
                'transfer' => $transfer,
                'total' => $cash + $transfer,
            ];
        }

        // Action / Attention: urgent overdue or unpaid billings
        $urgentBillings = Billing::with(['customer.region', 'customer.package'])
            ->where('status', '!=', BillingStatus::PAID->value)
            ->whereDate('due_date', '<', now())
            ->orderBy('due_date')
            ->limit(5)
            ->get();

        // Recent 5 payments
        $recentPayments = Payment::with(['billing.customer', 'recorder'])
            ->latest('paid_at')
            ->limit(5)
            ->get();

        $regions = Region::orderBy('name')->get();

        return view('dashboard.index', compact(
            'metrics',
            'chartData',
            'urgentBillings',
            'recentPayments',
            'regions',
            'periodInput',
            'targetPeriod'
        ));
    }
}
