<?php

namespace Database\Factories;

use App\Models\SessionRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SessionRequest>
 */
class SessionRequestFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'phone' => null,
            'service_id' => null,
            'message' => fake()->sentence(),
        ];
    }

    public function handled(): static
    {
        return $this->state(['handled_at' => now()]);
    }
}
