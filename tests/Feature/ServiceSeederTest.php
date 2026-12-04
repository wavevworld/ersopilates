<?php

use App\Models\Service;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\seed;

uses(RefreshDatabase::class);

it('creates the four published services once', function () {
    seed(DatabaseSeeder::class);
    seed(DatabaseSeeder::class);

    expect(Service::query()->published()->ordered()->pluck('slug')->all())
        ->toBe(['private', 'duet', 'pre-post-natal', 'in-home']);
});

it('keeps edits when seeded again', function () {
    seed(DatabaseSeeder::class);
    Service::query()->where('slug', 'duet')->update(['description' => 'Edited', 'is_published' => false]);

    seed(DatabaseSeeder::class);

    $duet = Service::query()->where('slug', 'duet')->sole();

    expect($duet->description)->toBe('Edited')
        ->and($duet->is_published)->toBeFalse();
});

it('does nothing when services already exist', function () {
    Service::factory()->create(['slug' => 'mat-class']);

    seed(DatabaseSeeder::class);

    expect(Service::query()->pluck('slug')->all())->toBe(['mat-class']);
});

it('does not bring back a deleted service', function () {
    seed(DatabaseSeeder::class);
    Service::query()->where('slug', 'duet')->delete();

    seed(DatabaseSeeder::class);

    expect(Service::query()->where('slug', 'duet')->exists())->toBeFalse();
});
