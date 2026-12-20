<?php

namespace App\Services;

use App\Enums\PaymentMethod;
use App\Models\Payment;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReportQueryService
{
    /**
     * Rekapitulasi pembayaran bulanan (Grouping by Month).
     */
    public function getMonthlyRecap(int $year): Collection
    {
        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $periodExpr = $isSqlite ? "strftime('%Y-%m', paid_at)" : "DATE_FORMAT(paid_at, '%Y-%m')";

        return Payment::whereYear('paid_at', $year)
            ->selectRaw("
                {$periodExpr} as period,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as cash,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as transfer,
                COALESCE(SUM(amount), 0) as total,
                COUNT(*) as total_transactions
            ", [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->groupBy('period')
            ->orderBy('period')
            ->get();
    }

    /**
     * Rekapitulasi pembayaran harian/tanggal (Grouping by Date).
     */
    public function getDailyRecap(CarbonInterface|string $startDate, CarbonInterface|string $endDate): Collection
    {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';
        $dateExpr = $isSqlite ? "date(paid_at)" : "DATE(paid_at)";

        return Payment::whereBetween('paid_at', [$start, $end])
            ->selectRaw("
                {$dateExpr} as date,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as cash,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as transfer,
                COALESCE(SUM(amount), 0) as total,
                COUNT(*) as total_transactions
            ", [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    /**
     * Rekapitulasi pembayaran berdasarkan wilayah pelanggan (Grouping by Region).
     */
    public function getRegionRecap(?CarbonInterface $startDate = null, ?CarbonInterface $endDate = null): Collection
    {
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
                Carbon::parse($startDate)->startOfDay(),
                Carbon::parse($endDate)->endOfDay(),
            ]);
        }

        return $query->groupBy('regions.id', 'regions.name')
            ->orderBy('regions.name')
            ->get();
    }
}
