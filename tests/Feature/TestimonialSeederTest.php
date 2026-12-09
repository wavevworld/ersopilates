<?php

use App\Models\Testimonial;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

it('creates the three published testimonials once', function () {
    seed(DatabaseSeeder::class);
    seed(DatabaseSeeder::class);

    expect(Testimonial::query()->published()->ordered()->pluck('author_name')->all())
        ->toBe(['Chris L.', 'Miguel S.', 'Jaylen B.']);
});

it('does nothing when testimonials already exist', function () {
    Testimonial::factory()->create(['author_name' => 'Kept']);

    seed(DatabaseSeeder::class);

    expect(Testimonial::query()->pluck('author_name')->all())->toBe(['Kept']);
});
