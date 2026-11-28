<?php

namespace Database\Factories;

use App\Models\WaterMeter;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaterMeter>
 */
class WaterMeterFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'code' => strtoupper(fake()->unique()->bothify('MTR-###')),
            'name' => 'Meteran '.fake()->words(2, true),
            'location' => fake()->streetAddress(),
            'initial_meter' => 0,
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
