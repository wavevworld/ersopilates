<?php

use App\Enums\Setting;
use App\Filament\Pages\ManageTexts;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    config(['admin.emails' => ['owner@example.com']]);
    actingAs(User::factory()->create(['email' => 'owner@example.com']));
});

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/manage-texts')
        ->assertForbidden();
});

it('opens with the texts the page shows now', function () {
    SiteSetting::put(Setting::HeroHeadline, 'Pilates with Sofya');

    Livewire::test(ManageTexts::class)
        ->assertSchemaStateSet([
            'hero_headline' => 'Pilates with Sofya',
            'reply_promise' => 'Sofya usually replies within a day.',
        ]);
});

it('stores edited texts and leaves untouched ones to their defaults', function () {
    Livewire::test(ManageTexts::class)
        ->fillForm(['hero_headline' => '  Pilates with Sofya  ', 'about' => "First.\n\nSecond."])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::get(Setting::HeroHeadline))->toBe('Pilates with Sofya')
        ->and(SiteSetting::get(Setting::About))->toBe("First.\n\nSecond.")
        ->and(SiteSetting::get(Setting::ReplyPromise))->toBeNull();
});

it('brings the original text back when a field is emptied', function () {
    SiteSetting::put(Setting::AboutQuote, 'An old quote');

    Livewire::test(ManageTexts::class)
        ->fillForm(['about_quote' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(SiteSetting::get(Setting::AboutQuote))->toBeNull()
        ->and(SiteSetting::withDefaults()['about_quote'])->toBe(Setting::AboutQuote->default());
});

it('rejects a wrong email or an instagram link that is not https', function (string $field, string $value) {
    Livewire::test(ManageTexts::class)
        ->fillForm([$field => $value])
        ->call('save')
        ->assertHasFormErrors([$field]);
})->with([
    'email' => ['public_email', 'not an email'],
    'plain http' => ['instagram_url', 'http://instagram.com/sofyaershova'],
    'script' => ['instagram_url', 'javascript:alert(1)'],
]);
