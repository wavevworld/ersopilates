<?php

use App\Enums\BookingGoal;
use App\Enums\ReferralSource;
use App\Mail\NewSessionRequest;
use App\Models\Service;
use App\Models\SessionRequest;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\SendQueuedMailable;

uses(RefreshDatabase::class);

it('is queued, replies to the client and names them in the subject', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->make(['name' => 'Jane Doe', 'email' => 'jane@example.com']));

    expect($mail)->toBeInstanceOf(ShouldQueue::class);

    $mail->assertHasReplyTo('jane@example.com', 'Jane Doe');
    $mail->assertHasSubject('New session request from Jane Doe');
});

it('lists the request details and links to the admin panel', function () {
    $service = Service::factory()->create(['name' => 'Duet']);
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'phone' => '+1 310 555 0100',
        'service_id' => $service->id,
        'message' => 'Weekday mornings',
    ]));

    $mail->assertSeeInHtml('+1 310 555 0100')
        ->assertSeeInHtml('Duet')
        ->assertSeeInHtml('Weekday mornings')
        ->assertSeeInHtml('/admin/session-requests', escape: false);
});

it('shows the intake answers only when the client gave them', function () {
    $answered = new NewSessionRequest(SessionRequest::factory()->create([
        'goal' => BookingGoal::BackOrNeckPain,
        'referral_source' => ReferralSource::FriendOrClient,
    ]));
    $skipped = new NewSessionRequest(SessionRequest::factory()->create());

    $answered->assertSeeInHtml('Back or neck pain')
        ->assertSeeInHtml('Friend or client')
        ->assertSeeInText('Brings them: Back or neck pain')
        ->assertSeeInText('Heard from: Friend or client');
    $skipped->assertDontSeeInHtml('Brings them')
        ->assertDontSeeInHtml('Heard from');
});

it('says "Not sure yet" without a chosen session', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create(['service_id' => null]));

    $mail->assertSeeInHtml('Not sure yet');
});

it('escapes what the client typed', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'name' => '<b>Jane</b>',
        'message' => '<a href="https://evil.example">click</a>',
    ]));

    $mail->assertDontSeeInHtml('<b>Jane</b>', escape: false)
        ->assertDontSeeInHtml('<a href="https://evil.example">', escape: false)
        ->assertSeeInHtml('&lt;b&gt;Jane&lt;/b&gt;', escape: false)
        ->assertSeeInHtml('&lt;a href=&quot;https://evil.example&quot;&gt;click&lt;/a&gt;', escape: false);
});

it('does not turn Markdown the client typed into markup', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'name' => '[Jane](https://evil.example/name)',
        'message' => "# Urgent\n- one\n```\n    indented\n[Pay deposit](https://evil.example/pay) ![](https://evil.example/pixel.png)",
    ]));

    $mail->assertDontSeeInHtml('href="https://evil.example', escape: false)
        ->assertDontSeeInHtml('src="https://evil.example', escape: false)
        ->assertDontSeeInHtml('<h1>Urgent', escape: false)
        ->assertDontSeeInHtml('<li>', escape: false)
        ->assertDontSeeInHtml('<code>', escape: false)
        ->assertSeeInHtml('# Urgent<br>', escape: false)
        ->assertSeeInHtml('[Pay deposit](https://evil.example/pay)', escape: false);
});

it('renders any language the client writes in', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'message' => "Ångström しゅう\nline two",
    ]));

    $mail->assertSeeInHtml('Ångström しゅう<br>', escape: false)
        ->assertSeeInText('Ångström しゅう');
});

it('has a plain-text part without markup', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'name' => 'Jane & Co',
        'message' => "Lower back pain\nFree on weekday mornings",
    ]));

    $mail->assertSeeInText("Lower back pain\nFree on weekday mornings")
        ->assertSeeInText('Name: Jane & Co')
        ->assertDontSeeInText('<br>');
});

it('keeps the line breaks the client typed', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'message' => "Lower back pain\nFree on weekday mornings",
    ]));

    $mail->assertSeeInOrderInHtml(['Lower back pain', '<br>', 'Free on weekday mornings'], escape: false);
});

it('is dropped from the queue when the request no longer exists', function () {
    $job = new SendQueuedMailable(new NewSessionRequest(SessionRequest::factory()->create()));

    expect($job->deleteWhenMissingModels)->toBeTrue();
});
