<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Seeds the starting services into an empty table only, so services edited or deleted
     * in the admin panel never change or come back when the seeder runs again.
     */
    public function run(): void
    {
        if (Service::query()->exists()) {
            return;
        }

        foreach ($this->services() as $index => $service) {
            Service::query()->firstOrCreate(
                ['slug' => $service['slug']],
                [...$service, 'sort_order' => $index + 1, 'is_published' => true],
            );
        }
    }

    /**
     * @return list<array{slug: string, name: string, description: string}>
     */
    private function services(): array
    {
        return [
            [
                'slug' => 'private',
                'name' => 'Private',
                'description' => 'A program designed for your body, whether you are new to Pilates or have practiced for years. Builds stamina, strength, stability, and mobility.',
            ],
            [
                'slug' => 'duet',
                'name' => 'Duet',
                'description' => 'A tailored session for two. Great for couples, friends, or family.',
            ],
            [
                'slug' => 'pre-post-natal',
                'name' => 'Pre & Post Natal',
                'description' => 'Starts with a thorough assessment, then modifications that support your changing body through pregnancy and after.',
            ],
            [
                'slug' => 'in-home',
                'name' => 'In-Home',
                'description' => 'Sofya comes to you. A fully equipped studio or just a mat, she works with your space.',
            ],
        ];
    }
}
