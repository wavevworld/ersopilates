<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Escape Markdown syntax in echoed values, so text visitors type cannot become links or images in mail.
        Markdown::withSecuredEncoding();

        RateLimiter::for('session-requests', fn (Request $request): Limit => Limit::perHour(5)->by((string) $request->ip()));
    }
}
