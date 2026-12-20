<?php

namespace Database\Factories;

use App\Models\Package;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Package>
 */
class PackageFactory extends Factory
{
    protected $model = Package::class;

    public function definition(): array
    {
        return [
            'name' => fake()->word() . ' ' . fake()->randomElement(['Home', 'Biz', 'Gamer']),
            'speed_mbps' => fake()->randomElement([5, 10, 20, 50]),
            'price' => fake()->randomElement([100000, 150000, 200000, 300000]),
            'is_active' => true,
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'is_active' => false,
        ]);
    }
}
