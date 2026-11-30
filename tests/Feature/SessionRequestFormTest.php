<?php

use App\Mail\NewSessionRequest;
use App\Models\Service;
use App\Models\SessionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;

use function Pest\Laravel\from;
use function Pest\Laravel\get;
use function Pest\Laravel\post;
use function Pest\Laravel\withoutVite;

uses(RefreshDatabase::class);

beforeEach(function () {
    withoutVite();
    Mail::fake();
});

/**
 * Pest datasets arrive untyped, so overrides are accepted as any array.
 *
 * @param  array<mixed>  $overrides
 * @return array<mixed>
 */
function sessionRequestPayload(array $overrides = []): array
{
    return [
        'name' => 'Jane Doe',
        'email' => 'jane@example.com',
        'phone' => '+1 310 555 0100',
        'message' => 'Lower back pain, free on weekday mornings.',
        'website' => '',
        'rendered_at' => Crypt::encryptString((string) now()->subSeconds(10)->getTimestamp()),
        ...$overrides,
    ];
}

it('stores the request and queues an email to the studio', function () {
    $service = Service::factory()->published()->create();

    post('/session-requests', sessionRequestPayload(['service_id' => $service->id]))
        ->assertRedirect(route('home').'#book')
        ->assertSessionHas('session_request_sent', true);

    $request = SessionRequest::query()->sole();

    expect($request->name)->toBe('Jane Doe')
        ->and($request->service_id)->toBe($service->id)
        ->and($request->handled_at)->toBeNull();

    Mail::assertQueued(NewSessionRequest::class, fn (NewSessionRequest $mail): bool => $mail->hasTo(Config::string('studio.email'))
        && $mail->hasReplyTo('jane@example.com')
        && $mail->sessionRequest->is($request));
});

it('shows a thank-you message after sending', function () {
    post('/session-requests', sessionRequestPayload());

    get('/')->assertSee('Thank you. Sofya will get back to you soon');
});

it('accepts a request without a session or phone', function () {
    post('/session-requests', sessionRequestPayload(['phone' => null, 'service_id' => null]))
        ->assertSessionHasNoErrors();

    expect(SessionRequest::query()->sole()->service_id)->toBeNull();
});

it('rejects invalid input and returns to the form', function (array $overrides, string $field) {
    from(route('home'))
        ->post('/session-requests', sessionRequestPayload($overrides))
        ->assertRedirect(route('home').'#book')
        ->assertSessionHasErrors($field);

    expect(SessionRequest::query()->count())->toBe(0);
    Mail::assertNothingQueued();
})->with([
    'missing name' => [['name' => ''], 'name'],
    'bad email' => [['email' => 'not-an-email'], 'email'],
    'long message' => [['message' => str_repeat('a', 2001)], 'message'],
    'unknown session' => [['service_id' => 999], 'service_id'],
]);

it('rejects a session that is not published', function () {
    $hidden = Service::factory()->create();

    post('/session-requests', sessionRequestPayload(['service_id' => $hidden->id]))
        ->assertSessionHasErrors('service_id');
});

it('silently drops bot submissions', function (array $overrides) {
    post('/session-requests', sessionRequestPayload($overrides))
        ->assertRedirect(route('home').'#book')
        ->assertSessionHas('session_request_sent', true);

    expect(SessionRequest::query()->count())->toBe(0);
    Mail::assertNothingQueued();
})->with([
    'honeypot filled' => [['website' => 'https://spam.example']],
    'sent too fast' => [fn () => ['rendered_at' => Crypt::encryptString((string) now()->getTimestamp())]],
    'forged timestamp' => [['rendered_at' => '1700000000']],
    'missing timestamp' => [['rendered_at' => null]],
]);

it('limits requests per IP address', function () {
    foreach (range(1, 5) as $attempt) {
        post('/session-requests', sessionRequestPayload())->assertRedirect();
    }

    post('/session-requests', sessionRequestPayload())->assertTooManyRequests();

    expect(SessionRequest::query()->count())->toBe(5);
});

it('keeps the request when its session is deleted', function () {
    $service = Service::factory()->published()->create();
    $request = SessionRequest::factory()->create(['service_id' => $service->id]);

    $service->delete();

    expect($request->refresh()->service_id)->toBeNull();
});
