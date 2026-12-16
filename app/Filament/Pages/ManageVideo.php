<?php

namespace App\Filament\Pages;

use App\Enums\Setting;
use App\Models\SiteSetting;
use App\Support\YouTube;
use BackedEnum;
use Closure;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * The studio clip in the about portrait and the YouTube video above the about section.
 *
 * @property-read Schema $form
 */
class ManageVideo extends Page
{
    public const CLIP_DISK = 'public';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFilm;

    protected static ?string $navigationLabel = 'Video';

    protected static ?string $title = 'Video';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $id = SiteSetting::get(Setting::YouTubeVideoId);

        $this->form->fill([
            'studio_clip' => SiteSetting::get(Setting::StudioClip),
            'youtube_url' => $id === null ? null : 'https://www.youtube.com/watch?v='.$id,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                // Browsers play H.264; iPhones record HEVC unless "Most Compatible" is set, and save
                // it as a QuickTime .mov. MOV and MP4 are near-identical containers, so a .mov is
                // stored as .mp4: nginx then serves it as video/mp4, which Firefox plays too.
                FileUpload::make('studio_clip')
                    ->label('Studio clip')
                    ->helperText('A short silent video (MP4 or MOV, up to 50 MB) that plays in the portrait in About. On iPhone: set Settings > Camera > Formats to "Most Compatible" before filming. Leave empty to show the clip that came with the site.')
                    ->acceptedFileTypes(['video/mp4', 'video/quicktime'])
                    ->maxSize(51200)
                    ->disk(self::CLIP_DISK)
                    ->directory('videos')
                    ->getUploadedFileNameForStorageUsing(fn (): string => Str::ulid().'.mp4')
                    ->visibility('public'),
                TextInput::make('youtube_url')
                    ->label('YouTube video')
                    ->helperText('Paste the link to a video. It shows above About Sofya; leave empty to hide the block.')
                    ->maxLength(255)
                    ->rule(fn (): Closure => function (string $attribute, mixed $value, Closure $fail): void {
                        if (is_string($value) && YouTube::idFrom($value) === null) {
                            $fail('This does not look like a YouTube video link.');
                        }
                    }),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('save')
                    ->footer([
                        Actions::make([
                            Action::make('save')->submit('save'),
                        ]),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $clip = is_string($data['studio_clip'] ?? null) ? $data['studio_clip'] : null;
        $url = is_string($data['youtube_url'] ?? null) ? $data['youtube_url'] : null;
        $old = SiteSetting::get(Setting::StudioClip);

        DB::transaction(function () use ($clip, $url, $old): void {
            SiteSetting::put(Setting::StudioClip, $clip);
            SiteSetting::put(Setting::YouTubeVideoId, $url === null ? null : YouTube::idFrom($url));

            // Filament keeps replaced uploads on disk; a rolled-back save must keep the file.
            if ($old !== null && $old !== $clip) {
                DB::afterCommit(fn () => Storage::disk(self::CLIP_DISK)->delete($old));
            }
        });

        Notification::make()->success()->title('Saved')->send();
    }
}
