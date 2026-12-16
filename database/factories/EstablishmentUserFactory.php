<?php

namespace Database\Factories;

use App\Enums\ActiveStatus;
use App\Models\Establishment;
use App\Models\EstablishmentUser;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EstablishmentUser>
 */
class EstablishmentUserFactory extends Factory
{
    protected $model = EstablishmentUser::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'establishment_id' => Establishment::factory(),
        ];
    }

    public function inactive(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => ActiveStatus::Inactive,
        ]);
    }
}
