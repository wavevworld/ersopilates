<?php

use App\Models\Service;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('is unpublished, priceless and 55 minutes long by default', function () {
    $service = Service::query()->create(['name' => 'A', 'slug' => 'a', 'description' => 'Text'])->refresh();

    expect($service->is_published)->toBeFalse()
        ->and($service->duration_minutes)->toBe(55)
        ->and($service->price_cents)->toBeNull();
});

it('returns only published services', function () {
    $published = Service::factory()->published()->create();
    Service::factory()->create();

    expect(Service::query()->published()->pluck('id')->all())->toBe([$published->id]);
});

it('orders services by sort order, then id', function () {
    $last = Service::factory()->create(['sort_order' => 2]);
    $first = Service::factory()->create(['sort_order' => 1]);
    $second = Service::factory()->create(['sort_order' => 1]);

    expect(Service::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id, $last->id]);
});

it('puts a new service at the end of the list', function () {
    $first = Service::query()->create(['name' => 'A', 'slug' => 'a', 'description' => 'Text']);
    Service::factory()->create(['sort_order' => 7]);
    $last = Service::query()->create(['name' => 'B', 'slug' => 'b', 'description' => 'Text']);

    expect($first->sort_order)->toBe(1)
        ->and($last->sort_order)->toBe(8);
});
