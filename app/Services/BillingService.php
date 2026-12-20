<?php

namespace App\Services;

use App\Enums\BillingStatus;
use App\Enums\CustomerStatus;
use App\Models\Billing;
use App\Models\Customer;
use App\Models\Package;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use InvalidArgumentException;

class BillingService
{
    /**
     * Generate or retrieve a billing for a specific customer and period.
     */
    public function generateForCustomer(
        Customer $customer,
        CarbonInterface|string $period,
        float $discount = 0.0
    ): Billing {
        $periodDate = Carbon::parse($period)->startOfMonth();
        $periodString = $periodDate->toDateString();

        // Check if billing already exists for this period
        $existingBilling = Billing::where('customer_id', $customer->id)
            ->whereDate('billing_period', $periodDate->toDateString())
            ->first();

        if ($existingBilling) {
            return $existingBilling;
        }

        $package = Package::find($customer->package_id);

        if (! $package) {
            throw new InvalidArgumentException("Customer [{$customer->id}] has no valid package assigned.");
        }

        $packagePrice = (float) $package->price;
        $discountAmount = max(0.0, $discount);
        $amountDue = max(0.0, $packagePrice - $discountAmount);

        // Compute due_date based on customer's billing_day, capping to month's last day
        $dueDay = min((int) $customer->billing_day, $periodDate->daysInMonth);
        $dueDate = $periodDate->copy()->setDay($dueDay)->toDateString();

        return Billing::create([
            'customer_id' => $customer->id,
            'billing_period' => $periodString,
            'due_date' => $dueDate,
            'package_price' => $packagePrice,
            'discount' => $discountAmount,
            'amount_due' => $amountDue,
            'status' => $amountDue === 0.0 ? BillingStatus::PAID : BillingStatus::UNPAID,
        ]);
    }

    /**
     * Generate monthly billings for all ACTIVE customers for a specific period.
     *
     * @return Collection<int, Billing>
     */
    public function generateMonthlyBillings(CarbonInterface|string $period): Collection
    {
        $activeCustomers = Customer::with('package')
            ->where('status', CustomerStatus::ACTIVE)
            ->get();

        $generated = new Collection();

        foreach ($activeCustomers as $customer) {
            $billing = $this->generateForCustomer($customer, $period);
            $generated->push($billing);
        }

        return $generated;
    }
}
