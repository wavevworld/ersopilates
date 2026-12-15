<?php

use App\Filament\Resources\GalleryPhotos\Pages\ManageGalleryPhotos;
use App\Models\GalleryPhoto;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    config(['admin.emails' => ['owner@example.com']]);
    actingAs(User::factory()->create(['email' => 'owner@example.com']));
});

it('lists the strip photos', function () {
    $photos = GalleryPhoto::factory()->count(2)->create();

    Livewire::test(ManageGalleryPhotos::class)
        ->assertCanSeeTableRecords($photos);
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/gallery-photos')
        ->assertForbidden();
});

it('adds a photo at the end of the strip with its size', function () {
    GalleryPhoto::factory()->create(['sort_order' => 4]);

    Livewire::test(ManageGalleryPhotos::class)
        ->callAction(CreateAction::class, ['path' => photo('wide.png', 3, 2), 'alt' => 'Sofya on the Cadillac'])
        ->assertHasNoFormErrors();

    $photo = GalleryPhoto::query()->where('alt', 'Sofya on the Cadillac')->sole();

    expect($photo->sort_order)->toBe(5)
        ->and($photo->isLandscape())->toBeTrue()
        ->and($photo->path)->toStartWith('gallery/');
    Storage::disk('public')->assertExists($photo->path);
});

it('requires a photo and a description', function () {
    Livewire::test(ManageGalleryPhotos::class)
        ->callAction(CreateAction::class, ['path' => null, 'alt' => ''])
        ->assertHasFormErrors(['path' => 'required', 'alt' => 'required']);
});

it('removes the file with the photo', function () {
    $path = (string) photo('strip.png')->store('gallery', 'public');
    $photo = GalleryPhoto::factory()->create(['path' => $path]);

    Livewire::test(ManageGalleryPhotos::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($photo));

    expect(GalleryPhoto::query()->count())->toBe(0);
    Storage::disk('public')->assertMissing($path);
});
