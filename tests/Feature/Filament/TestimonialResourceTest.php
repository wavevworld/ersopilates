<?php

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.emails' => ['owner@example.com']]);
    actingAs(User::factory()->create(['email' => 'owner@example.com']));
});

it('lists testimonials', function () {
    $testimonials = Testimonial::factory()->count(2)->create();

    Livewire::test(ManageTestimonials::class)
        ->assertCanSeeTableRecords($testimonials);
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/testimonials')
        ->assertForbidden();
});

it('creates a testimonial', function () {
    Livewire::test(ManageTestimonials::class)
        ->callAction(CreateAction::class, ['author_name' => 'Jane D.', 'author_role' => 'Dancer', 'quote' => 'Great'])
        ->assertHasNoFormErrors();

    $testimonial = Testimonial::query()->sole();

    expect($testimonial->author_name)->toBe('Jane D.')
        ->and($testimonial->author_role)->toBe('Dancer');
});

it('edits a testimonial', function () {
    $testimonial = Testimonial::factory()->create();

    Livewire::test(ManageTestimonials::class)
        ->callAction(TestAction::make(EditAction::class)->table($testimonial), ['quote' => 'Edited'])
        ->assertHasNoFormErrors();

    expect($testimonial->refresh()->quote)->toBe('Edited');
});

it('deletes a testimonial', function () {
    $testimonial = Testimonial::factory()->create();

    Livewire::test(ManageTestimonials::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($testimonial));

    expect(Testimonial::query()->count())->toBe(0);
});

it('stores an uploaded photo on the public disk', function () {
    Storage::fake('public');

    Livewire::test(ManageTestimonials::class)
        ->callAction(CreateAction::class, [
            'author_name' => 'Jane D.',
            'quote' => 'Great',
            'photo_path' => photo('jane.png'),
        ])
        ->assertHasNoFormErrors();

    $path = Testimonial::query()->sole()->photo_path;

    expect($path)->toStartWith('testimonials/');
    Storage::disk('public')->assertExists((string) $path);
});

it('rejects a photo that is not a jpeg, png or webp image', function (string $name) {
    Storage::fake('public');

    Livewire::test(ManageTestimonials::class)
        ->callAction(CreateAction::class, [
            'author_name' => 'Jane D.',
            'quote' => 'Great',
            'photo_path' => UploadedFile::fake()->create($name, 10),
        ])
        ->assertHasFormErrors(['photo_path']);

    expect(Testimonial::query()->count())->toBe(0);
})->with(['notes.pdf', 'logo.svg']);

it('removes the old photo when it is replaced', function () {
    Storage::fake('public');
    $old = photo('old.png')->store('testimonials', 'public');
    $testimonial = Testimonial::factory()->create(['photo_path' => $old]);

    Livewire::test(ManageTestimonials::class)
        ->callAction(TestAction::make(EditAction::class)->table($testimonial), [
            // The upload state is a list of files; a list replaces the current photo.
            'photo_path' => [photo('new.png')],
        ])
        ->assertHasNoFormErrors();

    $new = (string) $testimonial->refresh()->photo_path;

    expect($new)->not->toBe($old);
    Storage::disk('public')->assertMissing((string) $old)->assertExists($new);
});

it('removes the photo with the testimonial', function () {
    Storage::fake('public');
    $path = photo('jane.png')->store('testimonials', 'public');
    $testimonial = Testimonial::factory()->create(['photo_path' => $path]);

    Livewire::test(ManageTestimonials::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($testimonial));

    Storage::disk('public')->assertMissing((string) $path);
});

/**
 * A real 1x1 PNG: square, as the upload requires, and built without the GD extension
 * that UploadedFile::fake()->image() needs.
 */
function photo(string $name): UploadedFile
{
    $png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';

    return UploadedFile::fake()->createWithContent($name, (string) base64_decode($png, true));
}
