<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Models\Billing;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'billing_id' => Billing::factory(),
            'paid_at' => now(),
            'amount' => 150000.00,
            'method' => PaymentMethod::CASH,
            'recorded_by' => User::factory(),
            'notes' => fake()->optional()->sentence(),
        ];
    }

    public function transfer(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => PaymentMethod::TRANSFER,
        ]);
    }
}
