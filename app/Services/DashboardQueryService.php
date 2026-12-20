<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Payment;
use App\Models\Region;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class DashboardQueryService
{
    /**
     * Get summary metrics for the dashboard.
     *
     * @return array<string, mixed>
     */
    public function getMetrics(?CarbonInterface $period = null): array
    {
        $targetPeriod = $period ? Carbon::parse($period)->startOfMonth() : Carbon::now()->startOfMonth();
        $startOfMonth = $targetPeriod->copy()->startOfMonth();
        $endOfMonth = $targetPeriod->copy()->endOfMonth();
        $today = Carbon::today();

        // 1. Customer Metrics
        $totalActiveCustomers = Customer::where('status', CustomerStatus::ACTIVE)->count();
        $totalInactiveCustomers = Customer::where('status', CustomerStatus::INACTIVE)->count();

        // 2. Billing Status Counts (for target period)
        $billingCounts = Billing::whereDate('billing_period', $startOfMonth->toDateString())
            ->selectRaw('status, COUNT(*) as count')
            ->groupBy('status')
            ->pluck('count', 'status')
            ->toArray();

        $totalPaidBillings = $billingCounts[BillingStatus::PAID->value] ?? 0;
        $totalUnpaidBillings = $billingCounts[BillingStatus::UNPAID->value] ?? 0;
        $totalPartialBillings = $billingCounts[BillingStatus::PARTIAL->value] ?? 0;

        // Overdue count (unpaid/partial with due_date < today)
        $totalOverdueBillings = Billing::where('status', '!=', BillingStatus::PAID->value)
            ->whereDate('due_date', '<', $today->toDateString())
            ->count();

        // 3. Payment Collections (in target month)
        $paymentTotals = Payment::whereBetween('paid_at', [$startOfMonth, $endOfMonth])
            ->selectRaw('
                COALESCE(SUM(amount), 0) as total_revenue,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as total_cash,
                COALESCE(SUM(CASE WHEN method = ? THEN amount ELSE 0 END), 0) as total_transfer
            ', [PaymentMethod::CASH->value, PaymentMethod::TRANSFER->value])
            ->first();

        $totalRevenue = (float) ($paymentTotals->total_revenue ?? 0);
        $totalCash = (float) ($paymentTotals->total_cash ?? 0);
        $totalTransfer = (float) ($paymentTotals->total_transfer ?? 0);

        // 4. Outstanding Amount (amount_due of all non-paid billings minus any partial payments)
        $totalUnpaidAmount = (float) Billing::where('status', '!=', BillingStatus::PAID->value)->sum('amount_due');
        $partialPaymentsOnUnpaid = (float) Payment::whereHas('billing', function ($query) {
            $query->where('status', '!=', BillingStatus::PAID->value);
        })->sum('amount');
        $netOutstanding = max(0.0, $totalUnpaidAmount - $partialPaymentsOnUnpaid);

        // 5. Customers per region
        $customersPerRegion = Region::withCount([
            'customers as active_count' => fn ($q) => $q->where('status', CustomerStatus::ACTIVE),
            'customers as total_count',
        ])->get()->map(fn (Region $r) => [
            'region_id' => $r->id,
            'region_name' => $r->name,
            'active_customers' => $r->active_count,
            'total_customers' => $r->total_count,
        ])->toArray();

        return [
            'period' => $startOfMonth->format('Y-m'),
            'customers' => [
                'active' => $totalActiveCustomers,
                'inactive' => $totalInactiveCustomers,
                'total' => $totalActiveCustomers + $totalInactiveCustomers,
                'by_region' => $customersPerRegion,
            ],
            'billings' => [
                'paid' => $totalPaidBillings,
                'unpaid' => $totalUnpaidBillings,
                'partial' => $totalPartialBillings,
                'overdue' => $totalOverdueBillings,
            ],
            'revenue' => [
                'total' => $totalRevenue,
                'cash' => $totalCash,
                'transfer' => $totalTransfer,
                'outstanding' => $netOutstanding,
            ],
        ];
    }
}
