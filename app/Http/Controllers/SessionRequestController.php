<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSessionRequestRequest;
use App\Mail\NewSessionRequest;
use App\Models\SessionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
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
            $accepted = RateLimiter::attempt(
                'session-requests:'.$request->ip(),
                self::MAX_PER_HOUR,
                function () use ($request): void {
                    $sessionRequest = SessionRequest::query()->create($request->validated());

                    Mail::to(Config::string('studio.email'))->queue(new NewSessionRequest($sessionRequest));
                },
                decaySeconds: 60 * 60,
            );

            if ($accepted === false) {
                return redirect()
                    ->to(route('home').'#book')
                    ->withInput($request->except('rendered_at'))
                    ->withErrors(['rate_limited' => 'Too many requests from your network. Please try again in an hour, or call or text instead.']);
            }
        }

        return redirect()
            ->to(route('home').'#book')
            ->with('session_request_sent', true);
    }
}
