<?php

namespace Database\Factories;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Models\Package;
use App\Models\Region;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Customer>
 */
class CustomerFactory extends Factory
{
    protected $model = Customer::class;

    public function definition(): array
    {
        return [
            'customer_code' => null, // Let booted create code or specify explicitly
            'region_id' => Region::factory(),
            'package_id' => Package::factory(),
            'name' => fake()->name(),
            'phone' => '08' . fake()->numerify('##########'),
            'address' => fake()->address(),
            'nik' => fake()->numerify('################'),
            'network_identifier' => 'pppoe-' . fake()->userName(),
            'billing_day' => fake()->numberBetween(1, 28),
            'started_at' => fake()->dateTimeBetween('-1 year', 'now')->format('Y-m-d'),
            'ended_at' => null,
            'status' => CustomerStatus::ACTIVE,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => CustomerStatus::INACTIVE,
            'ended_at' => now()->format('Y-m-d'),
        ]);
    }
}
