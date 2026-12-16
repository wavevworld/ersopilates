<?php

use App\Enums\PhotoSlot;
use App\Filament\Resources\SitePhotos\Pages\ManageSitePhotos;
use App\Filament\Resources\SitePhotos\SitePhotoResource;
use App\Models\SitePhoto;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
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

function slotPhoto(PhotoSlot $slot): SitePhoto
{
    return SitePhoto::query()->where('slot', $slot)->sole();
}

it('adds a row for every slot when opened', function () {
    expect(SitePhoto::query()->where('slot', PhotoSlot::VideoCover)->exists())->toBeFalse();

    $page = Livewire::test(ManageSitePhotos::class);

    expect(SitePhoto::query()->pluck('slot')->all())->toEqualCanonicalizing(PhotoSlot::cases());
    $page->assertCanSeeTableRecords(SitePhoto::query()->get())
        ->assertActionDoesNotExist('create');
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/site-photos')
        ->assertForbidden();
});

it('cannot delete a slot', function () {
    Livewire::test(ManageSitePhotos::class)
        ->assertActionDoesNotExist(TestAction::make(DeleteAction::class)->table(slotPhoto(PhotoSlot::Hero)));

    expect(SitePhotoResource::canDelete(slotPhoto(PhotoSlot::Hero)))->toBeFalse();
});

it('stores an uploaded photo with its size', function () {
    $hero = slotPhoto(PhotoSlot::Hero);

    Livewire::test(ManageSitePhotos::class)
        ->callAction(TestAction::make(EditAction::class)->table($hero), [
            'path' => [photo('hero.png', 3, 4)],
            'alt' => 'Sofya on the reformer',
        ])
        ->assertHasNoFormErrors();

    $hero->refresh();

    expect($hero->path)->toStartWith('site/')
        ->and([$hero->width, $hero->height])->toBe([3, 4])
        ->and($hero->altText())->toBe('Sofya on the reformer');
    Storage::disk('public')->assertExists((string) $hero->path);
});

it('requires a description with a photo', function () {
    Livewire::test(ManageSitePhotos::class)
        ->callAction(TestAction::make(EditAction::class)->table(slotPhoto(PhotoSlot::Hero)), [
            'path' => [photo('hero.png')],
            'alt' => '',
        ])
        ->assertHasFormErrors(['alt']);
});

it('rejects a file that is not a jpeg, png or webp image', function () {
    Livewire::test(ManageSitePhotos::class)
        ->callAction(TestAction::make(EditAction::class)->table(slotPhoto(PhotoSlot::Hero)), [
            'path' => [photo('logo.svg')],
            'alt' => 'Logo',
        ])
        ->assertHasFormErrors(['path']);
});

it('removes the old file when the photo is replaced or cleared', function () {
    $old = photo('old.png')->store('site', 'public');
    $hero = slotPhoto(PhotoSlot::Hero);
    $hero->update(['path' => $old, 'alt' => 'Old']);

    $hero->update(['path' => null]);

    Storage::disk('public')->assertMissing((string) $old);
    expect($hero->refresh()->width)->toBeNull();
});

it('falls back to the bundled photo and description without an upload', function () {
    $hero = slotPhoto(PhotoSlot::Hero);
    $hero->update(['alt' => 'Left over from an old photo']);

    expect($hero->imageUrl())->toBeNull()
        ->and($hero->altText())->toBe(PhotoSlot::Hero->defaultAlt());
});
