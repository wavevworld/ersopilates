<?php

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

it('says "Not sure yet" without a chosen session', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create(['service_id' => null]));

    $mail->assertSeeInHtml('Not sure yet');
});

it('escapes what the client typed', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'name' => '<b>Jane</b>',
        'message' => '<a href="https://evil.example">click</a>',
    ]));

    // The CSS inliner adds style attributes to real tags, so match their closing part.
    $mail->assertDontSeeInHtml('Jane</b>', escape: false)
        ->assertDontSeeInHtml('click</a>', escape: false)
        ->assertSeeInHtml('&lt;b&gt;Jane&lt;/b&gt;', escape: false)
        ->assertSeeInHtml('&lt;a href="https://evil.example"&gt;click&lt;/a&gt;', escape: false);
});

it('does not turn Markdown the client typed into links or images', function () {
    $mail = new NewSessionRequest(SessionRequest::factory()->create([
        'name' => '[Jane](https://evil.example/name)',
        'message' => '[Pay deposit](https://evil.example/pay) ![](https://evil.example/pixel.png)',
    ]));

    $mail->assertDontSeeInHtml('href="https://evil.example', escape: false)
        ->assertDontSeeInHtml('src="https://evil.example', escape: false)
        ->assertSeeInHtml('[Pay deposit](https://evil.example/pay)', escape: false);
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
