<?php

namespace App\Filament\Pages;

use App\Enums\Setting;
use App\Models\SiteSetting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * The texts of the page. An emptied field brings back the text the site came with.
 *
 * @property-read Schema $form
 */
class ManageTexts extends Page
{
    /** The settings edited on this page; each one is a form field of the same name. */
    public const SETTINGS = [
        Setting::HeroHeadline,
        Setting::HeroSubheading,
        Setting::About,
        Setting::AboutQuote,
        Setting::SessionsIntro,
        Setting::ReplyPromise,
        Setting::PublicEmail,
        Setting::InstagramUrl,
    ];

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static ?string $navigationLabel = 'Texts';

    protected static ?string $title = 'Texts';

    protected ?string $subheading = 'Empty a field and save to bring back the text the site came with.';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        $values = SiteSetting::withDefaults();

        $this->form->fill(array_combine(
            array_map(fn (Setting $key): string => $key->value, self::SETTINGS),
            array_map(fn (Setting $key): ?string => $values[$key->value], self::SETTINGS),
        ));
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Section::make('Top of the page')
                    ->components([
                        TextInput::make(Setting::HeroHeadline->value)
                            ->label('Headline')
                            ->maxLength(120),
                        Textarea::make(Setting::HeroSubheading->value)
                            ->label('Text under the headline')
                            ->rows(3)
                            ->maxLength(500),
                    ]),
                Section::make('About Sofya')
                    ->components([
                        Textarea::make(Setting::About->value)
                            ->label('About')
                            ->helperText('Leave an empty line between paragraphs.')
                            ->rows(16)
                            ->maxLength(5000),
                        Textarea::make(Setting::AboutQuote->value)
                            ->label('Quote')
                            ->helperText('Without quotation marks: the page adds them.')
                            ->rows(2)
                            ->maxLength(500),
                    ]),
                Section::make('Sessions')
                    ->components([
                        Textarea::make(Setting::SessionsIntro->value)
                            ->label('Text above the sessions')
                            ->rows(4)
                            ->maxLength(1000),
                    ]),
                Section::make('Contacts')
                    ->components([
                        TextInput::make(Setting::ReplyPromise->value)
                            ->label('Line under "Request a session"')
                            ->maxLength(200),
                        TextInput::make(Setting::PublicEmail->value)
                            ->label('Email shown on the page')
                            ->helperText('Session requests still arrive at the address set up with the site.')
                            ->email()
                            ->maxLength(255),
                        TextInput::make(Setting::InstagramUrl->value)
                            ->label('Instagram link')
                            ->url()
                            ->rule('starts_with:https://')
                            ->maxLength(255),
                    ]),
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

        DB::transaction(function () use ($data): void {
            foreach (self::SETTINGS as $key) {
                $value = is_string($data[$key->value] ?? null) ? trim($data[$key->value]) : null;

                // A text left as it came is not stored, so a later fix of the default reaches the page.
                SiteSetting::put($key, $value === $key->default() ? null : $value);
            }
        });

        Notification::make()->success()->title('Saved')->send();
    }
}
