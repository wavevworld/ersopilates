<?php

use App\Enums\Setting;
use App\Filament\Pages\ManageVideo;
use App\Models\SiteSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

use function Pest\Laravel\actingAs;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('public');
    config(['admin.emails' => ['owner@example.com']]);
    actingAs(User::factory()->create(['email' => 'owner@example.com']));
});

function clip(string $name = 'clip.mp4'): UploadedFile
{
    return UploadedFile::fake()->create($name, 100, 'video/mp4');
}

it('forbids users whose email is not listed', function () {
    actingAs(User::factory()->create(['email' => 'stranger@example.com']))
        ->get('/admin/manage-video')
        ->assertForbidden();
});

it('stores an uploaded clip and the id from a youtube link', function () {
    Livewire::test(ManageVideo::class)
        ->fillForm(['studio_clip' => clip(), 'youtube_url' => 'https://youtu.be/abc123XYZ_-?si=share'])
        ->call('save')
        ->assertHasNoFormErrors();

    $path = (string) SiteSetting::get(Setting::StudioClip);

    expect($path)->toStartWith('videos/')
        ->and(SiteSetting::get(Setting::YouTubeVideoId))->toBe('abc123XYZ_-');
    Storage::disk('public')->assertExists($path);
});

it('shows the saved video as a link', function () {
    SiteSetting::put(Setting::YouTubeVideoId, 'abc123XYZ_-');

    Livewire::test(ManageVideo::class)
        ->assertSchemaStateSet(['youtube_url' => 'https://www.youtube.com/watch?v=abc123XYZ_-']);
});

it('rejects a link that is not a youtube video', function (string $url) {
    Livewire::test(ManageVideo::class)
        ->fillForm(['youtube_url' => $url])
        ->call('save')
        ->assertHasFormErrors(['youtube_url']);

    expect(SiteSetting::get(Setting::YouTubeVideoId))->toBeNull();
})->with(['https://vimeo.com/123456', 'https://www.youtube.com/@sofyaershova', 'not a link']);

it('stores an iphone mov clip as mp4 so every browser plays it', function () {
    Livewire::test(ManageVideo::class)
        ->fillForm(['studio_clip' => UploadedFile::fake()->create('IMG_0042.MOV', 100, 'video/quicktime')])
        ->call('save')
        ->assertHasNoFormErrors();

    $path = (string) SiteSetting::get(Setting::StudioClip);

    expect($path)->toStartWith('videos/')->toEndWith('.mp4');
    Storage::disk('public')->assertExists($path);
});

it('rejects a clip that is not an mp4 or a mov', function () {
    Livewire::test(ManageVideo::class)
        ->fillForm(['studio_clip' => UploadedFile::fake()->create('clip.webm', 100, 'video/webm')])
        ->call('save')
        ->assertHasFormErrors(['studio_clip']);
});

it('removes the old clip when it is replaced or cleared, and hides the video block when emptied', function () {
    $old = clip('old.mp4')->store('videos', 'public');
    SiteSetting::put(Setting::StudioClip, (string) $old);
    SiteSetting::put(Setting::YouTubeVideoId, 'abc123XYZ_-');

    Livewire::test(ManageVideo::class)
        ->fillForm(['studio_clip' => null, 'youtube_url' => ''])
        ->call('save')
        ->assertHasNoFormErrors();

    Storage::disk('public')->assertMissing((string) $old);
    expect(SiteSetting::get(Setting::StudioClip))->toBeNull()
        ->and(SiteSetting::get(Setting::YouTubeVideoId))->toBeNull();
});
