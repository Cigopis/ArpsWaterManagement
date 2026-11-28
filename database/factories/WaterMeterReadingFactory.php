<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\WaterMeter;
use App\Models\WaterMeterReading;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<WaterMeterReading>
 */
class WaterMeterReadingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'water_meter_id' => WaterMeter::factory(),
            'user_id' => User::factory(),
            'recorded_date' => now()->toDateString(),
            'meter_value' => fake()->randomFloat(2, 5, 45),
            'notes' => fake()->optional(0.4)->sentence(),
            'verified_at' => null,
            'verified_by' => null,
        ];
    }

    public function verified(?User $admin = null): static
    {
        return $this->state(fn (array $attributes) => [
            'verified_at' => now(),
            'verified_by' => $admin?->id ?? User::factory()->admin(),
        ]);
    }
}
