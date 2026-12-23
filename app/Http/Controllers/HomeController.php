<?php

namespace App\Http\Controllers;

use App\Enums\Setting;
use App\Filament\Pages\ManageVideo;
use App\Models\GalleryPhoto;
use App\Models\Service;
use App\Models\SitePhoto;
use App\Models\SiteSetting;
use App\Models\Studio;
use App\Models\Testimonial;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Storage;

class HomeController extends Controller
{
    public function __invoke(): View
    {
        $texts = SiteSetting::withDefaults();
        $studios = Studio::query()->ordered()->get();

        return view('home', [
            'services' => Service::query()->published()->ordered()->get(),
            'testimonials' => Testimonial::query()->published()->ordered()->get(),
            'photos' => SitePhoto::bySlot(),
            'gallery' => GalleryPhoto::query()->ordered()->get(),
            'clipUrl' => $this->clipUrl(),
            'youtubeId' => SiteSetting::get(Setting::YouTubeVideoId),
            'texts' => $texts,
            'about' => $this->paragraphs((string) $texts[Setting::About->value]),
            'studios' => $studios,
            'schema' => $this->schema($texts, $studios),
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
     * Paragraphs of a text in which an empty line separates them.
     *
     * @return list<string>
     */
    private function paragraphs(string $text): array
    {
        return array_values(array_filter(
            array_map(trim(...), preg_split('/\R\s*\R/', $text) ?: []),
            fn (string $paragraph): bool => $paragraph !== '',
        ));
    }

    /**
     * schema.org data that lets search engines show the studio as a local business.
     *
     * @param  array<string, string|null>  $texts
     * @param  Collection<int, Studio>  $studios
     * @return array<string, mixed>
     */
    private function schema(array $texts, Collection $studios): array
    {
        $places = $studios->map(fn (Studio $studio): array => [
            '@type' => 'Place',
            'name' => $studio->name,
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => $studio->street,
                'addressLocality' => $studio->city,
                'addressRegion' => $studio->region,
                'postalCode' => $studio->postal_code,
                'addressCountry' => $studio->country,
            ],
        ])->all();

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => 'HealthClub',
            'name' => Config::string('studio.name'),
            'url' => rtrim(Config::string('app.url'), '/').'/',
            'email' => $texts[Setting::PublicEmail->value],
            'sameAs' => [$texts[Setting::InstagramUrl->value]],
        ];

        // Local business results take a single address, so the first studio is the main
        // one; every studio is listed as a place where sessions happen.
        if ($places !== []) {
            $schema['address'] = $places[0]['address'];
            $schema['location'] = $places;
        }

        return $schema;
    }
}
