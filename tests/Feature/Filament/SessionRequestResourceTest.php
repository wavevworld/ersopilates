<?php

use App\Enums\ReferralSource;
use App\Filament\Resources\SessionRequests\Pages\ManageSessionRequests;
use App\Filament\Resources\SessionRequests\SessionRequestResource;
use App\Models\SessionRequest;
use App\Models\User;
use Filament\Actions\DeleteAction;
use Filament\Actions\Testing\TestAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.emails' => ['owner@example.com']]);
    actingAs(User::factory()->create(['email' => 'owner@example.com']));
});

it('lists open requests by default and hides handled ones', function () {
    $open = SessionRequest::factory()->count(2)->create();
    $handled = SessionRequest::factory()->handled()->create();

    Livewire::test(ManageSessionRequests::class)
        ->assertCanSeeTableRecords($open)
        ->assertCanNotSeeTableRecords([$handled]);
});

it('filters requests by how the client heard about Sofya', function () {
    $fromInstagram = SessionRequest::factory()->create(['referral_source' => ReferralSource::Instagram]);
    $fromGoogle = SessionRequest::factory()->create(['referral_source' => ReferralSource::GoogleSearch]);

    Livewire::test(ManageSessionRequests::class)
        ->filterTable('referral_source', ReferralSource::Instagram->value)
        ->assertCanSeeTableRecords([$fromInstagram])
        ->assertCanNotSeeTableRecords([$fromGoogle]);
});

it('marks a request as handled', function () {
    $request = SessionRequest::factory()->create();

    Livewire::test(ManageSessionRequests::class)
        ->callAction(TestAction::make('markHandled')->table($request));

    expect($request->refresh()->handled_at)->not->toBeNull();
});

it('deletes a request', function () {
    $request = SessionRequest::factory()->create();

    Livewire::test(ManageSessionRequests::class)
        ->callAction(TestAction::make(DeleteAction::class)->table($request));

    expect(SessionRequest::query()->count())->toBe(0);
});

it('counts open requests in the navigation badge', function () {
    SessionRequest::factory()->count(2)->create();
    SessionRequest::factory()->handled()->create();

    expect(SessionRequestResource::getNavigationBadge())->toBe('2');
});

it('does not let admins create requests', function () {
    expect(SessionRequestResource::canCreate())->toBeFalse();
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/session-requests')
        ->assertForbidden();
});
