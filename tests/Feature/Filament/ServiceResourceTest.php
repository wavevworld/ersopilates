<?php

use App\Filament\Resources\Services\Pages\ManageServices;
use App\Models\Service;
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

it('lists services, with and without a price', function () {
    $services = Service::factory()->count(2)->sequence(['price_cents' => 1999], ['price_cents' => null])->create();

    Livewire::test(ManageServices::class)
        ->assertCanSeeTableRecords($services)
        ->assertSee('$19.99');
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/services')
        ->assertForbidden();
});

it('stores the price in cents', function (?string $input, ?int $cents) {
    Livewire::test(ManageServices::class)
        ->callAction(CreateAction::class, [
            'name' => 'Duet',
            'slug' => 'duet',
            'description' => 'Text',
            'price_cents' => $input,
            'duration_minutes' => 55,
        ])
        ->assertHasNoFormErrors();

    expect(Service::query()->sole()->price_cents)->toBe($cents);
})->with([
    'whole dollars' => ['120', 12000],
    'with cents' => ['19.99', 1999],
    'empty' => [null, null],
]);

it('rejects an invalid price', function (string $input) {
    Livewire::test(ManageServices::class)
        ->callAction(CreateAction::class, [
            'name' => 'Duet',
            'slug' => 'duet',
            'description' => 'Text',
            'price_cents' => $input,
            'duration_minutes' => 55,
        ])
        ->assertHasFormErrors(['price_cents']);

    expect(Service::query()->count())->toBe(0);
})->with(['negative' => '-1', 'three decimals' => '1.999']);

it('rejects a duplicate slug', function () {
    Service::factory()->create(['slug' => 'duet']);

    Livewire::test(ManageServices::class)
        ->callAction(CreateAction::class, [
            'name' => 'Duet',
            'slug' => 'duet',
            'description' => 'Text',
            'duration_minutes' => 55,
        ])
        ->assertHasFormErrors(['slug']);
});

it('edits a service without changing its slug or price', function () {
    $service = Service::factory()->create(['slug' => 'duet', 'price_cents' => 1999]);

    Livewire::test(ManageServices::class)
        ->callAction(TestAction::make(EditAction::class)->table($service), [
            'name' => 'Renamed',
            'slug' => 'other',
        ])
        ->assertHasNoFormErrors();

    $service->refresh();

    expect($service->name)->toBe('Renamed')
        ->and($service->slug)->toBe('duet')
        ->and($service->price_cents)->toBe(1999);
});

it('deletes a service', function () {
    $service = Service::factory()->create();

    Livewire::test(ManageServices::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($service));

    expect(Service::query()->count())->toBe(0);
});

it('rejects a slug that is not lowercase words joined by dashes', function (string $slug) {
    Livewire::test(ManageServices::class)
        ->callAction(CreateAction::class, [
            'name' => 'Duet',
            'slug' => $slug,
            'description' => 'Text',
            'duration_minutes' => 55,
        ])
        ->assertHasFormErrors(['slug']);
})->with(['uppercase' => 'Duet', 'underscore' => 'duet_session', 'leading dash' => '-duet', 'double dash' => 'duet--two']);

it('fills the slug from the name until the slug is edited by hand', function () {
    Livewire::test(ManageServices::class)
        ->mountAction(CreateAction::class)
        ->fillForm(['name' => 'Duet Session'])
        ->assertSchemaStateSet(['slug' => 'duet-session'])
        ->fillForm(['slug' => 'duet'])
        ->fillForm(['name' => 'Duet for Two'])
        ->assertSchemaStateSet(['slug' => 'duet']);
});

it('asks for a slug when the name has no latin letters', function () {
    Livewire::test(ManageServices::class)
        ->mountAction(CreateAction::class)
        ->fillForm(['name' => '体験レッスン', 'description' => 'Text', 'duration_minutes' => 55])
        ->assertSchemaStateSet(['slug' => ''])
        ->callMountedAction()
        ->assertHasFormErrors(['slug' => 'required']);
});

it('accepts prices up to 99999.99', function (string $input, bool $valid) {
    $component = Livewire::test(ManageServices::class)
        ->callAction(CreateAction::class, [
            'name' => 'Duet',
            'slug' => 'duet',
            'description' => 'Text',
            'price_cents' => $input,
            'duration_minutes' => 55,
        ]);

    $valid ? $component->assertHasNoFormErrors() : $component->assertHasFormErrors(['price_cents']);
})->with(['the maximum' => ['99999.99', true], 'above it' => ['100000', false]]);
