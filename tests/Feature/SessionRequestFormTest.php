<?php

use App\Enums\BookingGoal;
use App\Enums\ReferralSource;
use App\Http\Controllers\SessionRequestController;
use App\Http\Requests\StoreSessionRequestRequest;
use App\Mail\NewSessionRequest;
use App\Models\Service;
use App\Models\SessionRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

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

it('accepts a request without a session, phone or intake answers', function () {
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
    'unknown goal' => [['goal' => 'free_massage'], 'goal'],
    'unknown referral source' => [['referral_source' => 'tv'], 'referral_source'],
]);

it('stores what brings the client and how they heard about Sofya', function () {
    post('/session-requests', sessionRequestPayload(['goal' => 'injury_recovery', 'referral_source' => 'instagram']))
        ->assertSessionHas('session_request_sent', true);

    $request = SessionRequest::query()->sole();

    expect($request->goal)->toBe(BookingGoal::InjuryRecovery)
        ->and($request->referral_source)->toBe(ReferralSource::Instagram);
});

it('asks both intake questions as optional choices on the form', function () {
    get('/')
        ->assertSee('What brings you to Pilates? (optional)')
        ->assertSeeInOrder(['name="goal"', 'value="pregnancy_or_postnatal"', 'Pregnancy or postnatal'], false)
        ->assertSee('How did you hear about Sofya? (optional)')
        ->assertSeeInOrder(['name="referral_source"', 'value="studio"', 'FORM or The Pilates Room studio'], false);
});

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
    'honeypot filled and sent too fast' => [fn () => ['website' => 'x', 'rendered_at' => Crypt::encryptString((string) now()->subSeconds(2)->getTimestamp())]],
    'sent instantly' => [fn () => ['rendered_at' => Crypt::encryptString((string) now()->getTimestamp())]],
    'forged timestamp' => [['rendered_at' => '1700000000']],
    'missing timestamp' => [['rendered_at' => null]],
    'timestamp as an array' => [['rendered_at' => ['1700000000']]],
]);

it('asks a person who was too quick to send again', function () {
    post('/session-requests', sessionRequestPayload(['rendered_at' => Crypt::encryptString((string) now()->subSeconds(2)->getTimestamp())]))
        ->assertRedirect(route('home').'#book')
        ->assertSessionHasErrors('too_fast')
        ->assertSessionMissing('session_request_sent');

    expect(SessionRequest::query()->count())->toBe(0);
});

it('shows the too-quick message on the form', function () {
    // No session assertions on the POST here: they restart the test session and drop its flash data.
    post('/session-requests', sessionRequestPayload(['rendered_at' => Crypt::encryptString((string) now()->subSeconds(2)->getTimestamp())]));

    get('/')->assertSee('That was quick. Please check your details and send again.');
});

it('asks to send again when the page was open too long', function () {
    $age = StoreSessionRequestRequest::maxFormAgeSeconds() + 1;

    post('/session-requests', sessionRequestPayload(['rendered_at' => Crypt::encryptString((string) now()->subSeconds($age)->getTimestamp())]))
        ->assertSessionHasErrors('form_expired');

    expect(SessionRequest::query()->count())->toBe(0);
});

it('lets the form live as long as the session', function () {
    Config::set('session.lifetime', 480);

    post('/session-requests', sessionRequestPayload(['rendered_at' => Crypt::encryptString((string) now()->subHours(3)->getTimestamp())]))
        ->assertSessionHasNoErrors();

    expect(SessionRequest::query()->count())->toBe(1);
});

it('keeps the original form token after a validation error', function () {
    $token = Crypt::encryptString((string) now()->subSeconds(10)->getTimestamp());

    post('/session-requests', sessionRequestPayload(['email' => 'jane@', 'rendered_at' => $token]));

    get('/')->assertSee('value="'.$token.'"', escape: false);
});

it('issues a fresh form token once the old one expired', function () {
    $token = Crypt::encryptString((string) now()->subDay()->getTimestamp());

    post('/session-requests', sessionRequestPayload(['rendered_at' => $token]));

    get('/')->assertDontSee($token, escape: false)
        ->assertSee('This page was open for a long time.');
});

it('limits accepted requests per IP address and keeps what was typed', function () {
    foreach (range(1, SessionRequestController::MAX_PER_HOUR) as $attempt) {
        post('/session-requests', sessionRequestPayload())->assertSessionHasNoErrors();
    }

    post('/session-requests', sessionRequestPayload())
        ->assertRedirect(route('home').'#book')
        ->assertSessionHasErrors('rate_limited')
        ->assertSessionHasInput('message', 'Lower back pain, free on weekday mornings.');

    expect(SessionRequest::query()->count())->toBe(SessionRequestController::MAX_PER_HOUR);
    Mail::assertQueuedCount(SessionRequestController::MAX_PER_HOUR);
});

it('does not count rejected input toward the limit', function () {
    foreach (range(1, SessionRequestController::MAX_PER_HOUR) as $attempt) {
        post('/session-requests', sessionRequestPayload(['email' => 'jane@']))->assertSessionHasErrors('email');
    }

    post('/session-requests', sessionRequestPayload())->assertSessionHasNoErrors();

    expect(SessionRequest::query()->count())->toBe(1);
});

it('keeps the request when its session is deleted', function () {
    $service = Service::factory()->published()->create();
    $request = SessionRequest::factory()->create(['service_id' => $service->id]);

    $service->delete();

    expect($request->refresh()->service_id)->toBeNull();
});

it('names the session field the way the form does', function () {
    post('/session-requests', sessionRequestPayload(['service_id' => 999]))
        ->assertSessionHasErrors(['service_id' => 'The selected session is invalid.']);
});

it('counts a request before storing it, so parallel requests cannot slip past the limit', function () {
    $attemptsWhileStoring = null;
    SessionRequest::creating(function () use (&$attemptsWhileStoring): void {
        $attemptsWhileStoring = RateLimiter::attempts('session-requests:127.0.0.1');
    });

    post('/session-requests', sessionRequestPayload())->assertSessionHasNoErrors();

    expect($attemptsWhileStoring)->toBe(1);
});

it('does not keep the request when queueing the mail fails', function () {
    Mail::shouldReceive('to')->andThrow(new RuntimeException('Queue is down'));

    post('/session-requests', sessionRequestPayload())->assertServerError();

    expect(SessionRequest::query()->count())->toBe(0);
});

it('throttles any traffic to the form endpoint', function () {
    foreach (range(1, 30) as $attempt) {
        post('/session-requests', sessionRequestPayload(['email' => 'jane@']));
    }

    post('/session-requests', sessionRequestPayload(['email' => 'jane@']))->assertTooManyRequests();
});
