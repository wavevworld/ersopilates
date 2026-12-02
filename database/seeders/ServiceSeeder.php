<?php

namespace Database\Seeders;

use App\Models\Service;
use Illuminate\Database\Seeder;

class ServiceSeeder extends Seeder
{
    /**
     * Existing services are left untouched, so edits made in the admin panel survive re-seeding.
     */
    public function run(): void
    {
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
                'name' => 'Private Pilates Session',
                'description' => "Whether you have practiced Pilates for a long time or are just starting out, I'll create a personalized program designed for your body's needs. It will help build your stamina and strength, enhance your stability, and improve your mobility.",
            ],
            [
                'slug' => 'duet',
                'name' => 'Duet Session',
                'description' => 'A tailored session for two individuals. Great for couples, friends, or family!',
            ],
            [
                'slug' => 'pre-post-natal',
                'name' => 'Pre & Post Natal Pilates',
                'description' => "Pilates, with its focus on breathwork, balance, and alignment, is an excellent choice for prenatal fitness. It can be a wonderful complement to a healthy pregnancy, helping to prevent or manage common issues like diastasis recti, pelvic floor dysfunction, and back pain. After a thorough assessment, I'll create a personalized program with modifications that support your changing body and keep you feeling your best throughout this special time.",
            ],
            [
                'slug' => 'in-home',
                'name' => 'In-Home Private Lessons',
                'description' => 'Book a private Pilates session in the comfort of your home. Whether you have an equipped Pilates studio or just a mat, I will work with your space, on your time.',
            ],
        ];
    }
}
