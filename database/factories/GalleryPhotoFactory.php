<?php

namespace Database\Factories;

use App\Models\GalleryPhoto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<GalleryPhoto>
 */
class GalleryPhotoFactory extends Factory
{
    /**
     * Define the model's default state. The path points at no real file.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'path' => 'gallery/'.fake()->uuid().'.webp',
            'alt' => fake()->sentence(),
            'sort_order' => 0,
        ];
    }
}
