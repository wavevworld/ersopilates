<?php

use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('is unpublished by default', function () {
    $testimonial = Testimonial::query()->create(['author_name' => 'A', 'quote' => 'Text'])->refresh();

    expect($testimonial->is_published)->toBeFalse();
});

it('returns only published testimonials', function () {
    $published = Testimonial::factory()->published()->create();
    Testimonial::factory()->create();

    expect(Testimonial::query()->published()->pluck('id')->all())->toBe([$published->id]);
});

it('orders testimonials by sort order, then id', function () {
    $last = Testimonial::factory()->create(['sort_order' => 2]);
    $first = Testimonial::factory()->create(['sort_order' => 1]);
    $second = Testimonial::factory()->create(['sort_order' => 1]);

    expect(Testimonial::query()->ordered()->pluck('id')->all())->toBe([$first->id, $second->id, $last->id]);
});
