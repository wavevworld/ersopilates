<?php

namespace Database\Factories;

use App\Models\Studio;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Studio>
 */
class StudioFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->company().' Pilates',
            'street' => fake()->streetAddress(),
            'city' => 'Hermosa Beach',
            'region' => 'CA',
            'postal_code' => '90254',
            'country' => 'US',
            'sort_order' => 0,
        ];
    }
}
