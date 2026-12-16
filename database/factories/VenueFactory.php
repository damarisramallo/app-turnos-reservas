<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\Venue;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Venue>
 */
class VenueFactory extends Factory
{
    protected $model = Venue::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'establishment_id' => Establishment::factory(),
            'name' => fake()->unique()->words(2, true),
            'address' => fake()->address(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActiveStatus::Inactive,
        ]);
    }
}
