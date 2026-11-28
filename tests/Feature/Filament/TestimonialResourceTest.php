<?php

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
