<?php

use App\Models\GalleryPhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
});

it('copies the bundled strip into an empty gallery in order', function () {
    expect(Artisan::call('site:import-gallery'))->toBe(0);

    $photos = GalleryPhoto::query()->ordered()->get();

    expect($photos->pluck('alt')->all())->toBe([
        'Sofya extending one leg up over the ladder barrel',
        'Sofya kneeling on the reformer, pulling the straps',
        'Sofya in a star shape on the ladder barrel',
        'Sofya in a bridge on the reformer',
    ])
        ->and($photos->map->isLandscape()->all())->toBe([false, false, false, true]);

    foreach ($photos as $photo) {
        Storage::disk('public')->assertExists($photo->path);
    }
});

it('leaves a gallery that already has photos alone', function () {
    GalleryPhoto::factory()->create();

    expect(Artisan::call('site:import-gallery'))->toBe(0);

    expect(GalleryPhoto::query()->count())->toBe(1);
});
