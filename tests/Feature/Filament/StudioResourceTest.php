<?php

use App\Filament\Resources\Studios\Pages\ManageStudios;
use App\Models\Studio;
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

it('comes with the studios that were on the site', function () {
    expect(Studio::query()->ordered()->pluck('name')->all())->toBe(['FORM Classical Pilates LA', 'The Pilates Room']);

    Livewire::test(ManageStudios::class)
        ->assertCanSeeTableRecords(Studio::query()->get());
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/studios')
        ->assertForbidden();
});

it('adds a studio at the end of the list', function () {
    Livewire::test(ManageStudios::class)
        ->callAction(CreateAction::class, ['name' => 'Beach Studio', 'street' => '1 Ocean Dr', 'postal_code' => '90254'])
        ->assertHasNoFormErrors();

    $studio = Studio::query()->where('name', 'Beach Studio')->sole();

    expect($studio->sort_order)->toBe(3)
        ->and($studio->city)->toBe('Hermosa Beach')
        ->and($studio->country)->toBe('US');
});

it('edits and deletes a studio', function () {
    $studio = Studio::factory()->create(['name' => 'Old name']);

    Livewire::test(ManageStudios::class)
        ->callAction(TestAction::make(EditAction::class)->table($studio), ['name' => 'New name', 'note' => 'Reformer only'])
        ->assertHasNoFormErrors()
        ->callAction(TestAction::make(DeleteAction::class)->table($studio));

    expect(Studio::query()->whereKey($studio->getKey())->exists())->toBeFalse();
});

it('requires a two-letter country code', function () {
    Livewire::test(ManageStudios::class)
        ->callAction(CreateAction::class, ['name' => 'X', 'street' => '1 Main St', 'postal_code' => '1', 'country' => 'USA'])
        ->assertHasFormErrors(['country']);
});
