<?php

namespace App\Http\Controllers;

use App\Enums\Setting;
use App\Filament\Pages\ManageVideo;
use App\Models\GalleryPhoto;
use App\Models\Service;
use App\Models\SitePhoto;
use App\Models\SiteSetting;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        return view('home', [
            'services' => Service::query()->published()->ordered()->get(),
            'testimonials' => Testimonial::query()->published()->ordered()->get(),
            'photos' => SitePhoto::bySlot(),
            'gallery' => GalleryPhoto::query()->ordered()->get(),
            'clipUrl' => $this->clipUrl(),
            'youtubeId' => SiteSetting::get(Setting::YouTubeVideoId),
            'locations' => $this->locations(),
            'schema' => $this->schema(),
        ]);
    }

    /**
     * The clip Sofya uploaded, or the one that came with the site.
     */
    private function clipUrl(): string
    {
        $path = SiteSetting::get(Setting::StudioClip);

        return $path === null ? asset('videos/sofya-teaching.mp4') : Storage::disk(ManageVideo::CLIP_DISK)->url($path);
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
     * @return list<array{name: string, note?: string, street: string, city: string, region: string, postal_code: string, country: string}>
     */
    private function locations(): array
    {
        /** @var list<array{name: string, note?: string, street: string, city: string, region: string, postal_code: string, country: string}> */
        return Config::array('studio.locations');
    }
}
