<?php

namespace App\Filament\Resources\SitePhotos;

use App\Filament\Resources\SitePhotos\Pages\ManageSitePhotos;
use App\Models\SitePhoto;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Model;

/**
 * The fixed photo places of the page: their rows come with the migration, so they are
 * only edited here, never created or deleted.
 */
class SitePhotoResource extends Resource
{
    protected static ?string $model = SitePhoto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?string $navigationLabel = 'Page photos';

    protected static ?string $modelLabel = 'page photo';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                PhotoFields::upload('path', 'site')
                    ->helperText('Leave empty to show the photo that came with the site.'),
                PhotoFields::alt()
                    ->requiredWith('path'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                ImageColumn::make('preview')
                    ->state(fn (SitePhoto $record): string => $record->url()),
                TextColumn::make('slot')
                    ->label('Place'),
                TextColumn::make('alt')
                    ->label('Description')
                    ->state(fn (SitePhoto $record): string => $record->altText())
                    ->description(fn (SitePhoto $record): ?string => $record->path === null ? 'Photo that came with the site' : null)
                    ->limit(80),
            ])
            ->defaultSort('id')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
            ]);
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function canDelete(Model $record): bool
    {
        return false;
    }

    public static function canDeleteAny(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageSitePhotos::route('/'),
        ];
    }
}
