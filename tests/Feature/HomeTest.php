<?php

use App\Enums\PhotoSlot;
use App\Enums\Setting;
use App\Models\GalleryPhoto;
use App\Models\Service;
use App\Models\SitePhoto;
use App\Models\SiteSetting;
use App\Models\Studio;
use App\Models\Testimonial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

use function Pest\Laravel\get;
use function Pest\Laravel\withoutVite;

uses(RefreshDatabase::class);

beforeEach(function () {
    withoutVite();
});

it('renders the landing page', function () {
    get('/')
        ->assertOk()
        ->assertSee('Classical Pilates, one to one')
        ->assertSee('<title>ErSo Pilates | Classical Pilates in Hermosa Beach</title>', escape: false);
});

it('lists published services in their order and hides the rest', function () {
    Service::factory()->published()->create(['name' => 'Second', 'sort_order' => 2]);
    Service::factory()->published()->create(['name' => 'First', 'sort_order' => 1]);
    Service::factory()->create(['name' => 'Hidden draft']);

    get('/')
        ->assertSeeInOrder(['First', 'Second'])
        ->assertDontSee('Hidden draft');
});

it('shows a price only when one is set', function () {
    Service::factory()->published()->create(['name' => 'Duet', 'price_cents' => 12050]);
    Service::factory()->published()->create(['name' => 'Private', 'price_cents' => null]);

    $html = get('/')->assertSee('$120.50')->getContent();

    expect(substr_count((string) $html, 'data-price'))->toBe(1);
});

it('shows the length on every session', function () {
    Service::factory()->published()->create(['duration_minutes' => 55]);
    Service::factory()->published()->create(['duration_minutes' => 90]);

    $html = (string) get('/')->assertSee('90 min')->getContent();

    expect(substr_count($html, '55 min'))->toBe(1);
});

it('omits the sessions section when nothing is published', function () {
    Service::factory()->create();

    get('/')
        ->assertOk()
        ->assertDontSee('id="sessions"', escape: false)
        ->assertDontSee('href="#sessions"', escape: false);
});

it('shows published testimonials with an optional role', function () {
    Testimonial::factory()->published()->create(['author_name' => 'Jaylen B.', 'author_role' => 'former collegiate athlete']);
    Testimonial::factory()->published()->create(['author_name' => 'Miguel S.', 'author_role' => null]);
    Testimonial::factory()->create(['author_name' => 'Unpublished Person']);

    get('/')
        ->assertSee('Jaylen B., former collegiate athlete')
        ->assertSee('Miguel S.')
        ->assertDontSee('Miguel S.,')
        ->assertDontSee('Unpublished Person');
});

it('shows a client photo only for testimonials that have one', function () {
    Testimonial::factory()->published()->create(['author_name' => 'With Photo', 'photo_path' => 'testimonials/with.jpg']);
    Testimonial::factory()->published()->create(['author_name' => 'No Photo']);

    $html = get('/')->assertOk()->getContent();

    expect(substr_count((string) $html, '/storage/testimonials/'))->toBe(1)
        ->and($html)->toContain(Storage::disk('public')->url('testimonials/with.jpg'));
});

it('omits the clients section without published testimonials', function () {
    Testimonial::factory()->create();

    get('/')
        ->assertDontSee('id="clients"', escape: false)
        ->assertDontSee('href="#clients"', escape: false);
});

it('shows the studio email and no phone', function () {
    SiteSetting::put(Setting::PublicEmail, 'hello@example.com');

    get('/')
        ->assertSee('mailto:hello@example.com', escape: false)
        ->assertDontSee('sms:', escape: false)
        ->assertDontSee('tel:', escape: false);
});

it('publishes valid local business structured data', function () {
    $html = (string) get('/')->getContent();

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $matches);
    $data = json_decode($matches[1] ?? '', true, flags: JSON_THROW_ON_ERROR);

    expect($data)
        ->toHaveKey('@type', 'HealthClub')
        ->toHaveKey('name', 'ErSo Pilates')
        ->toHaveKey('address.streetAddress', '555 Pier Ave #10')
        ->toHaveKey('location.0.name', 'FORM Classical Pilates LA')
        ->toHaveKey('location.1.name', 'The Pilates Room')
        ->toHaveKey('location.1.address.streetAddress', '3205 Manhattan Ave')
        ->toHaveKey('location.1.address.postalCode', '90254');
    expect(str_contains($html, '"telephone"'))->toBeFalse();
});

it('lists each studio by name and address with map links and no booking fine print', function () {
    get('/')
        ->assertSeeInOrder([
            'FORM Classical Pilates LA',
            'Fully equipped Gratz Pilates studio',
            '555 Pier Ave #10, Hermosa Beach, CA 90254',
            'The Pilates Room',
            '3205 Manhattan Ave, Hermosa Beach, CA 90254',
        ])
        ->assertSee('https://www.google.com/maps/search/?api=1&amp;query='.urlencode('The Pilates Room, 3205 Manhattan Ave, Hermosa Beach, CA 90254'), escape: false)
        ->assertDontSee('Good to know')
        ->assertDontSee('Gratz studio');
});

it('offers the booking link again after the sessions and the testimonials', function () {
    Service::factory()->published()->create();
    Testimonial::factory()->published()->create();

    get('/')->assertSeeInOrder([
        'href="#book">Request a session</a>',
        'id="sessions"',
        'href="#book">Request a session</a>',
        'id="clients"',
        'href="#book">Request a session</a>',
        'id="book"',
        'Sofya usually replies within a day.',
    ], false);
});

it('escapes admin-entered text', function () {
    Testimonial::factory()->published()->create(['quote' => '<script>alert(1)</script>']);

    get('/')
        ->assertDontSee('<script>alert(1)</script>', escape: false)
        ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', escape: false);
});

it('prefixes service anchors so they cannot clash with section ids', function () {
    Service::factory()->published()->create(['slug' => 'book']);

    get('/')
        ->assertSee('id="session-book"', escape: false)
        ->assertSee('id="book"', escape: false);
});

it('builds canonical links from the app url, not the request host', function () {
    config(['app.url' => 'https://ersopilates.com']);

    get('http://203.0.113.10/')
        ->assertSee('<link rel="canonical" href="https://ersopilates.com/">', escape: false)
        ->assertSee('<meta property="og:url" content="https://ersopilates.com/">', escape: false)
        ->assertSee('"url":"https://ersopilates.com/"', escape: false);
});

it('hides the video block without a video id', function () {
    get('/')->assertDontSee('data-youtube', escape: false);
});

it('shows the video as its own local cover linking to youtube', function () {
    Storage::fake('public');
    SiteSetting::put(Setting::YouTubeVideoId, 'abc123XYZ_-');
    SitePhoto::ensureSlots();
    SitePhoto::query()->where('slot', PhotoSlot::VideoCover)->sole()
        ->update(['path' => photo('cover.png', 16, 9)->store('site', 'public'), 'alt' => 'Cover']);

    get('/')
        ->assertSeeInOrder([
            'href="https://www.youtube.com/watch?v=abc123XYZ_-" data-youtube="abc123XYZ_-"',
            '/storage/site/',
            'About Sofya',
        ], false)
        ->assertDontSee('<iframe', escape: false)
        ->assertDontSee('ytimg.com', escape: false);
});

it('plays the uploaded studio clip instead of the bundled one', function () {
    SiteSetting::put(Setting::StudioClip, 'videos/new-clip.mp4');

    get('/')
        ->assertSee('<source src="'.Storage::disk('public')->url('videos/new-clip.mp4').'" type="video/mp4">', false)
        ->assertDontSee('videos/sofya-teaching.mp4', false);
});

it('introduces the sessions with the classical method', function () {
    Service::factory()->published()->create();

    get('/')->assertSee('The Classical Pilates method of body conditioning');
});

it('quotes Sofya and links her Instagram in the about section', function () {
    get('/')
        ->assertSeeInOrder([
            'About Sofya',
            'the teacher-student bond are the key elements of Classical Pilates.',
            'href="https://www.instagram.com/sofyaershova/" target="_blank" rel="noopener">Instagram</a>',
        ], false)
        ->assertDontSee('Featured by');
});

it('shows the strip photos in their order, landscape ones wider', function () {
    Storage::fake('public');
    GalleryPhoto::factory()->create(['path' => photo('wide.png', 3, 2)->store('gallery', 'public'), 'alt' => 'Second photo', 'sort_order' => 2]);
    GalleryPhoto::factory()->create(['path' => photo('tall.png', 3, 4)->store('gallery', 'public'), 'alt' => 'First photo', 'sort_order' => 1]);

    get('/')->assertSeeInOrder([
        'About Sofya',
        'class="aspect-[3/4] h-full', 'alt="First photo"',
        'class="col-span-3 md:col-span-2 aspect-[3/2] h-full', 'alt="Second photo"',
    ], false);
});

it('omits the strip without photos', function () {
    get('/')->assertDontSee('md:grid-cols-5', false);
});

it('shows an uploaded page photo with its description and size', function () {
    Storage::fake('public');
    SitePhoto::query()->where('slot', PhotoSlot::Hero)->sole()
        ->update(['path' => photo('hero.png', 3, 4)->store('site', 'public'), 'alt' => 'Sofya on the Cadillac']);

    get('/')
        ->assertSee('/storage/site/', false)
        ->assertSee('width="3" height="4" fetchpriority="high"', false)
        ->assertSee('alt="Sofya on the Cadillac"', false)
        ->assertSee('aria-label="'.PhotoSlot::Portrait->defaultAlt().'"', false);
});

it('shows the portrait as the poster of a studio video that plays only on request', function () {
    get('/')
        ->assertSeeInOrder([
            'data-on-demand muted loop playsinline preload="none"',
            'role="img" aria-label="Portrait of Sofya Ershova in the studio"',
            '<source src="'.asset('videos/sofya-teaching.mp4').'" type="video/mp4">',
            '<button type="button" data-play hidden aria-label="Play the video"',
            'About Sofya',
        ], false)
        ->assertDontSee('autoplay', false);

    expect(public_path('videos/sofya-teaching.mp4'))->toBeFile();
});

it('shows the texts Sofya edited, with about split into escaped paragraphs', function () {
    SiteSetting::put(Setting::HeroHeadline, 'Pilates with Sofya');
    SiteSetting::put(Setting::About, "First paragraph.\r\n\r\nSecond <b>one</b>\nstill second.");

    get('/')
        ->assertSee('<h1>Pilates with Sofya</h1>', false)
        ->assertSee('<p class="max-w-[38rem]">First paragraph.</p>', false)
        ->assertSee('Second &lt;b&gt;one&lt;/b&gt;', false)
        ->assertDontSee('Classical Pilates, one to one')
        ->assertDontSee('Romana Pilates International certified');
});

it('lists the studios in their order', function () {
    Studio::query()->where('name', 'The Pilates Room')->update(['sort_order' => 0]);

    get('/')->assertSeeInOrder(['The Pilates Room', 'FORM Classical Pilates LA']);
});

it('leaves out the studios and the address without any studio', function () {
    Studio::query()->delete();

    $html = (string) get('/')->assertOk()->assertDontSee('<dt class="text-[0.95rem] font-semibold">Studios</dt>', false)->getContent();

    preg_match('#<script type="application/ld\+json">(.+?)</script>#s', $html, $matches);
    $data = json_decode($matches[1] ?? '', true, flags: JSON_THROW_ON_ERROR);

    expect($data)->toHaveKey('@type', 'HealthClub')
        ->and(is_array($data) && (isset($data['address']) || isset($data['location'])))->toBeFalse();
});
