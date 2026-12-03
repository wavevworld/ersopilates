<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSessionRequestRequest;
use App\Mail\NewSessionRequest;
use App\Models\SessionRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Mail;

class SessionRequestController extends Controller
{
    public function store(StoreSessionRequestRequest $request): RedirectResponse
    {
        // A caught bot sees the same success message, so it learns nothing.
        if (! $request->looksAutomated()) {
            $sessionRequest = SessionRequest::query()->create($request->validated());

            Mail::to(Config::string('studio.email'))->queue(new NewSessionRequest($sessionRequest));
        }

        return redirect()
            ->to(route('home').'#book')
            ->with('session_request_sent', true);
    }
}
