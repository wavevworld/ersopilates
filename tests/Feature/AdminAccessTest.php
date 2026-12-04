<?php

use App\Filament\Auth\Login;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;
use function Pest\Laravel\assertAuthenticatedAs;
use function Pest\Laravel\get;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.emails' => ['owner@example.com']]);
});

it('redirects guests to the admin login', function () {
    get('/admin')->assertRedirect('/admin/login');
});

it('allows a listed email into the panel', function () {
    $user = User::factory()->create(['email' => 'owner@example.com']);

    actingAs($user)->get('/admin')->assertOk();
});

it('matches listed emails case-insensitively', function () {
    $user = User::factory()->create(['email' => 'Owner@Example.com']);

    actingAs($user)->get('/admin')->assertOk();
});

it('forbids users whose email is not listed', function () {
    $user = User::factory()->create(['email' => 'stranger@example.com']);

    actingAs($user)->get('/admin')->assertForbidden();
});

it('forbids everyone when the list is empty', function () {
    config(['admin.emails' => []]);
    $user = User::factory()->create(['email' => 'owner@example.com']);

    actingAs($user)->get('/admin')->assertForbidden();
});

it('stores emails lowercase and trimmed', function () {
    $user = User::factory()->create(['email' => ' Owner@Example.com ']);

    expect($user->refresh()->email)->toBe('owner@example.com');
});

it('parses the admin list from the environment', function (string $value, array $expected) {
    $_SERVER['ADMIN_EMAILS'] = $value;

    try {
        $config = require config_path('admin.php');
    } finally {
        unset($_SERVER['ADMIN_EMAILS']);
    }

    expect($config)->toBe(['emails' => $expected]);
})->with([
    'one email' => ['owner@example.com', ['owner@example.com']],
    'spaces and case' => [' Owner@Example.com , Sister@Example.com ', ['owner@example.com', 'sister@example.com']],
    'empty items' => ['owner@example.com,,', ['owner@example.com']],
    'empty' => ['', []],
]);

it('signs in with the email typed in any case', function () {
    $user = User::factory()->create(['email' => 'owner@example.com', 'password' => 'secret-password']);

    Livewire::test(Login::class)
        ->fillForm(['email' => 'Owner@Example.COM', 'password' => 'secret-password'])
        ->call('authenticate')
        ->assertHasNoFormErrors();

    assertAuthenticatedAs($user);
});

it('uses the case-insensitive login page in the panel', function () {
    expect(Filament::getPanel('admin')?->getLoginRouteAction())->toBe(Login::class);
});
