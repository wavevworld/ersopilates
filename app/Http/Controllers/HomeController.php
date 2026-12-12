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
            'locations' => $this->locations(),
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
        $places = array_map(fn (array $location): array => [
            '@type' => 'Place',
            'name' => $location['name'],
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $location['street'],
                'addressLocality' => $location['city'],
                'addressRegion' => $location['region'],
                'postalCode' => $location['postal_code'],
                'addressCountry' => $location['country'],
            ],
        ], $this->locations());

        return [
            '@context' => 'https://schema.org',
            '@type' => 'HealthClub',
            'name' => Config::string('studio.name'),
            'url' => rtrim(Config::string('app.url'), '/').'/',
            'email' => Config::string('studio.email'),
            'sameAs' => [Config::string('studio.instagram')],
            // Local business results take a single address, so the first studio is the main
            // one; every studio is listed as a place where sessions happen.
            'address' => $places[0]['address'],
            'location' => $places,
        ];
    }

    /**
     * @return list<array{name: string, note: ?string, street: string, city: string, region: string, postal_code: string, country: string}>
     */
    private function locations(): array
    {
        /** @var list<array{name: string, note: ?string, street: string, city: string, region: string, postal_code: string, country: string}> */
        return Config::array('studio.locations');
    }
}
