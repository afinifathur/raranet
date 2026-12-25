<?php

namespace App\Services;

use App\Enums\BillingStatus;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class BillingCalendarService
{
    private const APP_TIMEZONE = 'Asia/Jakarta';

    /**
     * Build monthly summary cards and 7-column (Mon-Sun) calendar grid with a single SQL aggregation.
     *
     * @return array{
     *     target_period: Carbon,
     *     summary: array{total: int, paid: int, open: int, overdue: int},
     *     weeks: list<list<array<string, mixed>>>
     * }
     */
    public function getCalendarData(
        string $periodYm,
        ?int $regionId = null,
        ?string $status = null
    ): array {
        $targetPeriod = Carbon::createFromFormat('Y-m', $periodYm, self::APP_TIMEZONE)->startOfMonth();
        $periodString = $targetPeriod->toDateString();
        $todayString = Carbon::today(self::APP_TIMEZONE)->toDateString();

        $dailyRows = $this->baseFilteredQuery($periodString, $todayString, $regionId, $status)
            ->selectRaw('
                DATE(billings.due_date) as due_day,
                COUNT(billings.id) as total_count,
                COALESCE(SUM(CASE WHEN billings.status = ? THEN 1 ELSE 0 END), 0) as paid_count,
                COALESCE(SUM(CASE WHEN billings.status != ? THEN 1 ELSE 0 END), 0) as open_count,
                COALESCE(SUM(CASE WHEN billings.status != ? AND DATE(billings.due_date) < ? THEN 1 ELSE 0 END), 0) as overdue_count
            ', [
                BillingStatus::PAID->value,
                BillingStatus::PAID->value,
                BillingStatus::PAID->value,
                $todayString,
            ])
            ->groupByRaw('DATE(billings.due_date)')
            ->get()
            ->keyBy('due_day');

        $summary = [
            'total' => 0,
            'paid' => 0,
            'open' => 0,
            'overdue' => 0,
        ];

        foreach ($dailyRows as $row) {
            $summary['total'] += (int) $row->total_count;
            $summary['paid'] += (int) $row->paid_count;
            $summary['open'] += (int) $row->open_count;
            $summary['overdue'] += (int) $row->overdue_count;
        }

        $gridStart = $targetPeriod->copy()->startOfWeek(CarbonInterface::MONDAY);
        $gridEnd = $targetPeriod->copy()->endOfMonth()->endOfWeek(CarbonInterface::SUNDAY);

        $weeks = [];
        $currentWeek = [];
        $cursor = $gridStart->copy();

        while ($cursor->lte($gridEnd)) {
            $dateStr = $cursor->toDateString();
            $inMonth = $cursor->month === $targetPeriod->month && $cursor->year === $targetPeriod->year;
            $dayStats = $inMonth ? $dailyRows->get($dateStr) : null;

            $total = $dayStats ? (int) $dayStats->total_count : 0;
            $paid = $dayStats ? (int) $dayStats->paid_count : 0;
            $open = $dayStats ? (int) $dayStats->open_count : 0;
            $overdue = $dayStats ? (int) $dayStats->overdue_count : 0;

            $currentWeek[] = [
                'date' => $dateStr,
                'day' => $cursor->day,
                'in_month' => $inMonth,
                'is_today' => $dateStr === $todayString,
                'total' => $total,
                'paid' => $paid,
                'open' => $open,
                'overdue' => $overdue,
            ];

            if (count($currentWeek) === 7) {
                $weeks[] = $currentWeek;
                $currentWeek = [];
            }

            $cursor->addDay();
        }

        return [
            'target_period' => $targetPeriod,
            'summary' => $summary,
            'weeks' => $weeks,
        ];
    }

    /**
     * Get detailed billings due on a specific date for the selected period and filters.
     *
     * @return Collection<int, object>
     */
    public function getDayBillings(
        string $periodYm,
        string $dateString,
        ?int $regionId = null,
        ?string $status = null
    ): Collection {
        $targetPeriod = Carbon::createFromFormat('Y-m', $periodYm, self::APP_TIMEZONE)->startOfMonth();
        $periodString = $targetPeriod->toDateString();
        $todayString = Carbon::today(self::APP_TIMEZONE)->toDateString();

        $paymentTotals = DB::table('payments')
            ->join('billings as b_sub', 'payments.billing_id', '=', 'b_sub.id')
            ->whereDate('b_sub.billing_period', $periodString)
            ->selectRaw('payments.billing_id, COALESCE(SUM(payments.amount), 0) as paid_amount')
            ->groupBy('payments.billing_id');

        $rows = $this->baseFilteredQuery($periodString, $todayString, $regionId, $status)
            ->leftJoinSub($paymentTotals, 'pt', 'pt.billing_id', '=', 'billings.id')
            ->leftJoin('users as wa_user', 'billings.wa_contacted_by', '=', 'wa_user.id')
            ->join('regions', 'customers.region_id', '=', 'regions.id')
            ->join('packages', 'customers.package_id', '=', 'packages.id')
            ->whereDate('billings.due_date', $dateString)
            ->selectRaw('
                billings.id as billing_id,
                customers.name as customer_name,
                customers.customer_code,
                regions.name as region_name,
                packages.name as package_name,
                billings.amount_due,
                COALESCE(pt.paid_amount, 0) as paid_amount,
                CASE
                    WHEN billings.amount_due > COALESCE(pt.paid_amount, 0)
                        THEN billings.amount_due - COALESCE(pt.paid_amount, 0)
                    ELSE 0
                END as remaining_amount,
                billings.status as raw_status,
                CASE
                    WHEN billings.status != ? AND DATE(billings.due_date) < ? THEN ?
                    ELSE billings.status
                END as effective_status,
                billings.wa_contacted_at,
                wa_user.name as wa_contacted_by_name
            ', [BillingStatus::PAID->value, $todayString, 'OVERDUE'])
            ->orderBy('regions.name')
            ->orderBy('customers.name')
            ->orderBy('billings.id')
            ->get();

        return $rows->map(static function (object $row): object {
            $row->amount_due = (float) $row->amount_due;
            $row->paid_amount = (float) $row->paid_amount;
            $row->remaining_amount = (float) $row->remaining_amount;
            $row->wa_contacted = $row->wa_contacted_at !== null;
            $row->wa_contacted_at_label = $row->wa_contacted_at
                ? Carbon::parse($row->wa_contacted_at)->timezone(self::APP_TIMEZONE)->format('d/m H:i')
                : null;
            $row->detail_url = route('billings.show', $row->billing_id);

            return $row;
        });
    }

    private function baseFilteredQuery(
        string $periodString,
        string $todayString,
        ?int $regionId,
        ?string $status
    ): Builder {
        $query = DB::table('billings')
            ->join('customers', 'billings.customer_id', '=', 'customers.id')
            ->whereDate('billings.billing_period', $periodString);

        if ($regionId !== null) {
            $query->where('customers.region_id', $regionId);
        }

        if ($status === 'OVERDUE') {
            $query->where('billings.status', '!=', BillingStatus::PAID->value)
                ->whereDate('billings.due_date', '<', $todayString);
        } elseif (in_array($status, [BillingStatus::PAID->value, BillingStatus::UNPAID->value, BillingStatus::PARTIAL->value], true)) {
            $query->where('billings.status', $status);
        }

        return $query;
    }
}
