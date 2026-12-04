<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Config;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $services = Service::query()->published()->ordered()->get();
        $durations = $services->pluck('duration_minutes')->unique();

        return view('home', [
            'services' => $services,
            'testimonials' => Testimonial::query()->published()->ordered()->get(),
            // One shared length is stated once; otherwise each session shows its own.
            'sharedDuration' => $durations->count() === 1 ? $durations->first() : null,
            'schema' => $this->schema(),
        ]);
    }

    /**
     * schema.org data that lets search engines show the studio as a local business.
     *
     * @return array<string, mixed>
     */
    private function schema(): array
    {
        return [
            '@context' => 'https://schema.org',
            '@type' => 'HealthClub',
            'name' => Config::string('studio.name'),
            'url' => rtrim(Config::string('app.url'), '/').'/',
            'email' => Config::string('studio.email'),
            'telephone' => Config::string('studio.phone_e164'),
            'sameAs' => [Config::string('studio.instagram')],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => Config::string('studio.address.street'),
                'addressLocality' => Config::string('studio.address.city'),
                'addressRegion' => Config::string('studio.address.region'),
                'postalCode' => Config::string('studio.address.postal_code'),
                'addressCountry' => Config::string('studio.address.country'),
            ],
        ];
    }
}
