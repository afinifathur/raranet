<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Enums\PaymentMethod;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportQueryService
{
    private const APP_TIMEZONE = 'Asia/Jakarta';

    /**
     * Summary KPI for actual payments received within date range (and optional region).
     *
     * @return array{total: float, cash: float, transfer: float, transactions: int}
     */
    public function getReceiptsSummary(
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
        ?int $regionId = null
    ): array {
        $start = Carbon::parse($startDate, self::APP_TIMEZONE)->startOfDay();
        $end = Carbon::parse($endDate, self::APP_TIMEZONE)->endOfDay();

        $query = DB::table('payments')
            ->whereBetween('payments.paid_at', [$start, $end]);

        if ($regionId !== null) {
            $query->join('billings', 'payments.billing_id', '=', 'billings.id')
                ->join('customers', 'billings.customer_id', '=', 'customers.id')
                ->where('customers.region_id', $regionId);
        }

        $row = $query->selectRaw('
                COALESCE(SUM(payments.amount), 0) as total,
                COALESCE(SUM(CASE WHEN payments.method = ? THEN payments.amount ELSE 0 END), 0) as cash,
                COALESCE(SUM(CASE WHEN payments.method = ? THEN payments.amount ELSE 0 END), 0) as transfer,
                COUNT(payments.id) as transactions
            ', [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->first();

        return [
            'total' => (float) ($row->total ?? 0),
            'cash' => (float) ($row->cash ?? 0),
            'transfer' => (float) ($row->transfer ?? 0),
            'transactions' => (int) ($row->transactions ?? 0),
        ];
    }

    /**
     * Rekapitulasi pembayaran bulanan (Grouping by Month of paid_at).
     */
    public function getMonthlyRecap(int $year, ?int $regionId = null): Collection
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $periodExpr = $isSqlite ? "strftime('%Y-%m', payments.paid_at)" : "DATE_FORMAT(payments.paid_at, '%Y-%m')";

        $query = Payment::query()
            ->whereYear('payments.paid_at', $year);

        if ($regionId !== null) {
            $query->join('billings', 'payments.billing_id', '=', 'billings.id')
                ->join('customers', 'billings.customer_id', '=', 'customers.id')
                ->where('customers.region_id', $regionId);
        }

        return $query->selectRaw("
                {$periodExpr} as period,
                COALESCE(SUM(CASE WHEN payments.method = ? THEN payments.amount ELSE 0 END), 0) as cash,
                COALESCE(SUM(CASE WHEN payments.method = ? THEN payments.amount ELSE 0 END), 0) as transfer,
                COALESCE(SUM(payments.amount), 0) as total,
                COUNT(payments.id) as total_transactions
            ", [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->groupBy('period')
            ->orderBy('period')
            ->get();
    }

    /**
     * Rekapitulasi pembayaran harian/tanggal (Grouping by Date of paid_at).
     */
    public function getDailyRecap(
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
        ?int $regionId = null
    ): Collection {
        $start = Carbon::parse($startDate, self::APP_TIMEZONE)->startOfDay();
        $end = Carbon::parse($endDate, self::APP_TIMEZONE)->endOfDay();

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $dateExpr = $isSqlite ? 'date(payments.paid_at)' : 'DATE(payments.paid_at)';

        $query = Payment::query()
            ->whereBetween('payments.paid_at', [$start, $end]);

        if ($regionId !== null) {
            $query->join('billings', 'payments.billing_id', '=', 'billings.id')
                ->join('customers', 'billings.customer_id', '=', 'customers.id')
                ->where('customers.region_id', $regionId);
        }

        return $query->selectRaw("
                {$dateExpr} as date,
                COALESCE(SUM(CASE WHEN payments.method = ? THEN payments.amount ELSE 0 END), 0) as cash,
                COALESCE(SUM(CASE WHEN payments.method = ? THEN payments.amount ELSE 0 END), 0) as transfer,
                COALESCE(SUM(payments.amount), 0) as total,
                COUNT(payments.id) as total_transactions
            ", [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    /**
     * Rekapitulasi pembayaran berdasarkan wilayah pelanggan (Grouping by Region).
     */
    public function getRegionRecap(
        ?CarbonInterface $startDate = null,
        ?CarbonInterface $endDate = null,
        ?int $regionId = null
    ): Collection {
        $cashVal = PaymentMethod::CASH->value;
        $transferVal = PaymentMethod::TRANSFER->value;

        $query = DB::table('regions')
            ->join('customers', 'regions.id', '=', 'customers.region_id')
            ->join('billings', 'customers.id', '=', 'billings.customer_id')
            ->join('payments', 'billings.id', '=', 'payments.billing_id')
            ->select(
                'regions.id as region_id',
                'regions.name as region_name',
                DB::raw("COALESCE(SUM(CASE WHEN payments.method = '{$cashVal}' THEN payments.amount ELSE 0 END), 0) as cash"),
                DB::raw("COALESCE(SUM(CASE WHEN payments.method = '{$transferVal}' THEN payments.amount ELSE 0 END), 0) as transfer"),
                DB::raw('COALESCE(SUM(payments.amount), 0) as total'),
                DB::raw('COUNT(payments.id) as total_payments')
            );

        if ($startDate && $endDate) {
            $query->whereBetween('payments.paid_at', [
                Carbon::parse($startDate, self::APP_TIMEZONE)->startOfDay(),
                Carbon::parse($endDate, self::APP_TIMEZONE)->endOfDay(),
            ]);
        }

        if ($regionId !== null) {
            $query->where('regions.id', $regionId);
        }

        return $query->groupBy('regions.id', 'regions.name')
            ->orderBy('regions.name')
            ->get();
    }

    /**
     * Streaming query for receipts XLSX/PDF export (excludes NIK).
     */
    public function buildReceiptsExportQuery(
        CarbonInterface|string $startDate,
        CarbonInterface|string $endDate,
        ?int $regionId = null
    ): Builder {
        $start = Carbon::parse($startDate, self::APP_TIMEZONE)->startOfDay();
        $end = Carbon::parse($endDate, self::APP_TIMEZONE)->endOfDay();

        $query = DB::table('payments')
            ->join('billings', 'payments.billing_id', '=', 'billings.id')
            ->join('customers', 'billings.customer_id', '=', 'customers.id')
            ->join('regions', 'customers.region_id', '=', 'regions.id')
            ->join('users', 'payments.recorded_by', '=', 'users.id')
            ->whereBetween('payments.paid_at', [$start, $end])
            ->select([
                'payments.id',
                'payments.paid_at',
                'customers.customer_code',
                'customers.name as customer_name',
                'regions.name as region_name',
                'billings.billing_period',
                'payments.method',
                'payments.amount',
                'users.name as recorder_name',
                'payments.notes',
            ])
            ->orderBy('payments.paid_at')
            ->orderBy('payments.id');

        if ($regionId !== null) {
            $query->where('customers.region_id', $regionId);
        }

        return $query;
    }

    /**
     * Receivables (Piutang) report grouped by region and billing_period.
     * Pre-aggregates payments per billing_id to avoid double-counting partial payments.
     *
     * @return array{kpi: array<string, float|int>, by_region: Collection, by_period: Collection}
     */
    public function getReceivablesReport(?string $period = null, ?int $regionId = null): array
    {
        $today = Carbon::today(self::APP_TIMEZONE)->toDateString();
        $paidStatus = BillingStatus::PAID->value;

        $paymentTotals = DB::table('payments')
            ->selectRaw('billing_id, COALESCE(SUM(amount), 0) as paid_amount')
            ->groupBy('billing_id');

        $baseQuery = DB::table('billings')
            ->leftJoinSub($paymentTotals, 'pt', 'pt.billing_id', '=', 'billings.id')
            ->join('customers', 'billings.customer_id', '=', 'customers.id')
            ->join('regions', 'customers.region_id', '=', 'regions.id');

        if ($period !== null && $period !== '') {
            $periodDate = Carbon::createFromFormat('Y-m', $period, self::APP_TIMEZONE)->startOfMonth()->toDateString();
            $baseQuery->whereDate('billings.billing_period', $periodDate);
        } else {
            // All-periods receivables focus on open invoices with outstanding balance
            $baseQuery->whereRaw('(billings.amount_due - COALESCE(pt.paid_amount, 0)) > 0')
                ->where('billings.status', '!=', $paidStatus);
        }

        if ($regionId !== null) {
            $baseQuery->where('customers.region_id', $regionId);
        }

        $remainingExpr = 'CASE WHEN billings.amount_due > COALESCE(pt.paid_amount, 0) THEN billings.amount_due - COALESCE(pt.paid_amount, 0) ELSE 0 END';
        $paidExpr = 'LEAST(billings.amount_due, COALESCE(pt.paid_amount, 0))';
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        if ($isSqlite) {
            $paidExpr = 'CASE WHEN COALESCE(pt.paid_amount, 0) < billings.amount_due THEN COALESCE(pt.paid_amount, 0) ELSE billings.amount_due END';
        }

        $kpiRow = (clone $baseQuery)->selectRaw("
            COALESCE(SUM(billings.amount_due), 0) as total_amount_due,
            COALESCE(SUM({$paidExpr}), 0) as total_paid,
            COALESCE(SUM({$remainingExpr}), 0) as total_outstanding,
            COALESCE(SUM(CASE WHEN billings.status != ? AND ({$remainingExpr}) > 0 THEN 1 ELSE 0 END), 0) as unpaid_count,
            COALESCE(SUM(CASE WHEN billings.status != ? AND ({$remainingExpr}) > 0 AND DATE(billings.due_date) < ? THEN 1 ELSE 0 END), 0) as overdue_count
        ", [$paidStatus, $paidStatus, $today])->first();

        $byRegion = (clone $baseQuery)
            ->selectRaw("
                regions.id as region_id,
                regions.name as region_name,
                COUNT(billings.id) as total_invoices,
                COALESCE(SUM(CASE WHEN billings.status != ? AND ({$remainingExpr}) > 0 THEN 1 ELSE 0 END), 0) as unpaid_count,
                COALESCE(SUM(CASE WHEN billings.status != ? AND ({$remainingExpr}) > 0 AND DATE(billings.due_date) < ? THEN 1 ELSE 0 END), 0) as overdue_count,
                COALESCE(SUM(billings.amount_due), 0) as total_amount_due,
                COALESCE(SUM({$paidExpr}), 0) as total_paid,
                COALESCE(SUM({$remainingExpr}), 0) as total_outstanding
            ", [$paidStatus, $paidStatus, $today])
            ->groupBy('regions.id', 'regions.name')
            ->orderByDesc('total_outstanding')
            ->orderBy('regions.name')
            ->get();

        $byPeriod = (clone $baseQuery)
            ->selectRaw("
                billings.billing_period,
                COUNT(billings.id) as total_invoices,
                COALESCE(SUM(CASE WHEN billings.status != ? AND ({$remainingExpr}) > 0 THEN 1 ELSE 0 END), 0) as unpaid_count,
                COALESCE(SUM(CASE WHEN billings.status != ? AND ({$remainingExpr}) > 0 AND DATE(billings.due_date) < ? THEN 1 ELSE 0 END), 0) as overdue_count,
                COALESCE(SUM(billings.amount_due), 0) as total_amount_due,
                COALESCE(SUM({$paidExpr}), 0) as total_paid,
                COALESCE(SUM({$remainingExpr}), 0) as total_outstanding
            ", [$paidStatus, $paidStatus, $today])
            ->groupBy('billings.billing_period')
            ->orderByDesc('billings.billing_period')
            ->get();

        return [
            'kpi' => [
                'total_amount_due' => (float) ($kpiRow->total_amount_due ?? 0),
                'total_paid' => (float) ($kpiRow->total_paid ?? 0),
                'total_outstanding' => (float) ($kpiRow->total_outstanding ?? 0),
                'unpaid_count' => (int) ($kpiRow->unpaid_count ?? 0),
                'overdue_count' => (int) ($kpiRow->overdue_count ?? 0),
            ],
            'by_region' => $byRegion,
            'by_period' => $byPeriod,
        ];
    }

    /**
     * Build Field Collection (Daftar Penagihan) query for invoices with remaining_amount > 0.
     * Explicitly excludes customers.nik.
     */
    public function buildCollectionQuery(
        ?string $period = null,
        ?int $regionId = null,
        string $status = 'OPEN'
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
            ->whereRaw('(billings.amount_due - COALESCE(pt.paid_amount, 0)) > 0')
            ->selectRaw('
                billings.id as billing_id,
                customers.id as customer_id,
                customers.customer_code,
                customers.name as customer_name,
                customers.address as customer_address,
                customers.phone as customer_phone,
                customers.status as customer_status,
                customers.deleted_at as customer_deleted_at,
                regions.name as region_name,
                packages.name as package_name,
                billings.billing_period,
                billings.due_date,
                billings.amount_due,
                COALESCE(pt.paid_amount, 0) as paid_amount,
                (billings.amount_due - COALESCE(pt.paid_amount, 0)) as remaining_amount,
                billings.status as raw_status,
                CASE
                    WHEN billings.status != ? AND DATE(billings.due_date) < ? THEN ?
                    ELSE billings.status
                END as effective_status
            ', [BillingStatus::PAID->value, $today, 'OVERDUE']);

        if ($period !== null && $period !== '') {
            $periodDate = Carbon::createFromFormat('Y-m', $period, self::APP_TIMEZONE)->startOfMonth()->toDateString();
            $query->whereDate('billings.billing_period', $periodDate);
        }

        if ($regionId !== null) {
            $query->where('customers.region_id', $regionId);
        }

        if ($status === 'OVERDUE') {
            $query->where('billings.status', '!=', BillingStatus::PAID->value)
                ->whereDate('billings.due_date', '<', $today);
        } elseif ($status === 'UNPAID') {
            $query->where('billings.status', BillingStatus::UNPAID->value);
        } elseif ($status === 'PARTIAL') {
            $query->where('billings.status', BillingStatus::PARTIAL->value);
        } else {
            $query->whereIn('billings.status', [BillingStatus::UNPAID->value, BillingStatus::PARTIAL->value]);
        }

        return $query->orderBy('regions.name')
            ->orderBy('billings.due_date')
            ->orderBy('customers.name')
            ->orderBy('billings.id');
    }

    /**
     * Summary counts and total outstanding for Field Collection.
     *
     * @return array{invoice_count: int, customer_count: int, total_outstanding: float}
     */
    public function getCollectionSummary(
        ?string $period = null,
        ?int $regionId = null,
        string $status = 'OPEN'
    ): array {
        $today = Carbon::today(self::APP_TIMEZONE)->toDateString();

        $paymentTotals = DB::table('payments')
            ->selectRaw('billing_id, COALESCE(SUM(amount), 0) as paid_amount')
            ->groupBy('billing_id');

        $query = DB::table('billings')
            ->leftJoinSub($paymentTotals, 'pt', 'pt.billing_id', '=', 'billings.id')
            ->join('customers', 'billings.customer_id', '=', 'customers.id')
            ->whereRaw('(billings.amount_due - COALESCE(pt.paid_amount, 0)) > 0');

        if ($period !== null && $period !== '') {
            $periodDate = Carbon::createFromFormat('Y-m', $period, self::APP_TIMEZONE)->startOfMonth()->toDateString();
            $query->whereDate('billings.billing_period', $periodDate);
        }

        if ($regionId !== null) {
            $query->where('customers.region_id', $regionId);
        }

        if ($status === 'OVERDUE') {
            $query->where('billings.status', '!=', BillingStatus::PAID->value)
                ->whereDate('billings.due_date', '<', $today);
        } elseif ($status === 'UNPAID') {
            $query->where('billings.status', BillingStatus::UNPAID->value);
        } elseif ($status === 'PARTIAL') {
            $query->where('billings.status', BillingStatus::PARTIAL->value);
        } else {
            $query->whereIn('billings.status', [BillingStatus::UNPAID->value, BillingStatus::PARTIAL->value]);
        }

        $row = $query->selectRaw('
            COUNT(billings.id) as invoice_count,
            COUNT(DISTINCT customers.id) as customer_count,
            COALESCE(SUM(billings.amount_due - COALESCE(pt.paid_amount, 0)), 0) as total_outstanding
        ')->first();

        return [
            'invoice_count' => (int) ($row->invoice_count ?? 0),
            'customer_count' => (int) ($row->customer_count ?? 0),
            'total_outstanding' => (float) ($row->total_outstanding ?? 0),
        ];
    }
}
