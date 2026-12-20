<?php

namespace Database\Factories;

use App\Enums\BillingStatus;
use App\Models\Billing;
use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Billing>
 */
class BillingFactory extends Factory
{
    protected $model = Billing::class;

    public function definition(): array
    {
        $packagePrice = 150000.00;
        $discount = 0.00;
        $amountDue = $packagePrice - $discount;

        return [
            'customer_id' => Customer::factory(),
            'billing_period' => now()->startOfMonth()->toDateString(),
            'due_date' => now()->startOfMonth()->setDay(10)->toDateString(),
            'package_price' => $packagePrice,
            'discount' => $discount,
            'amount_due' => $amountDue,
            'status' => BillingStatus::UNPAID,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BillingStatus::PAID,
        ]);
    }

    public function partial(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => BillingStatus::PARTIAL,
        ]);
    }
}
