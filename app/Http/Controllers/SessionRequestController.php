<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSessionRequestRequest;
use App\Mail\NewSessionRequest;
use App\Models\SessionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;

class SessionRequestController extends Controller
{
    /**
     * Accepted requests per IP address per hour. Rejected input does not count.
     */
    public const int MAX_PER_HOUR = 5;

    public function store(StoreSessionRequestRequest $request): RedirectResponse
    {
        // A caught bot sees the same success message, so it learns nothing.
        if (! $request->looksAutomated()) {
            // Count first, then check: parallel requests cannot all pass a check made before anyone counted.
            $attempts = RateLimiter::increment('session-requests:'.$request->ip(), decaySeconds: 60 * 60);

            if ($attempts > self::MAX_PER_HOUR) {
                return redirect()
                    ->to(route('home').'#book')
                    ->withInput($request->except('rendered_at'))
                    ->withErrors(['rate_limited' => 'Too many requests from your network. Please try again in an hour, or call or text instead.']);
            }

            // The database queue shares this transaction, so a failed queue push also undoes the row.
            DB::transaction(function () use ($request): void {
                $sessionRequest = SessionRequest::query()->create($request->validated());

                Mail::to(Config::string('studio.email'))->queue(new NewSessionRequest($sessionRequest));
            });
        }

        return redirect()
            ->to(route('home').'#book')
            ->with('session_request_sent', true);
    }
}
