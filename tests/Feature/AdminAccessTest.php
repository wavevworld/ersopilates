<?php

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

use function Pest\Laravel\actingAs;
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
