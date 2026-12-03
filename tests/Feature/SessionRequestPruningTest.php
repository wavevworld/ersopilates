<?php

use App\Models\SessionRequest;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;

use function Pest\Laravel\freezeTime;

uses(RefreshDatabase::class);

function sessionRequestAgedDays(int $days, bool $handled = false): SessionRequest
{
    $request = SessionRequest::factory()->create();
    $request->forceFill([
        'created_at' => now()->subDays($days),
        'handled_at' => $handled ? now() : null,
    ])->save();

    return $request;
}

it('deletes requests older than the retention period, handled or not', function () {
    freezeTime();
    $oldHandled = sessionRequestAgedDays(SessionRequest::RETENTION_DAYS + 1, handled: true);
    $oldOpen = sessionRequestAgedDays(SessionRequest::RETENTION_DAYS + 1);

    expect(Artisan::call('model:prune', ['--model' => [SessionRequest::class]]))->toBe(0);

    expect(SessionRequest::find($oldHandled->id))->toBeNull()
        ->and(SessionRequest::find($oldOpen->id))->toBeNull();
});

it('keeps requests up to and including the retention period', function () {
    freezeTime();
    // Exactly RETENTION_DAYS old is not "older than", so it stays until the next run.
    $boundary = sessionRequestAgedDays(SessionRequest::RETENTION_DAYS);
    $recent = sessionRequestAgedDays(SessionRequest::RETENTION_DAYS - 1);

    expect(Artisan::call('model:prune', ['--model' => [SessionRequest::class]]))->toBe(0);

    expect(SessionRequest::find($boundary->id))->not->toBeNull()
        ->and(SessionRequest::find($recent->id))->not->toBeNull();
});

it('schedules the pruning daily', function () {
    $events = collect(app(Schedule::class)->events())
        ->filter(fn (Event $event): bool => str_contains((string) $event->command, 'model:prune')
            && str_contains((string) $event->command, 'SessionRequest'));

    expect($events)->toHaveCount(1)
        ->and($events->first()?->expression)->toBe('0 0 * * *');
});
