<?php

namespace App\Filament\Resources\GalleryPhotos;

use App\Filament\Resources\GalleryPhotos\Pages\ManageGalleryPhotos;
use App\Filament\Resources\SitePhotos\PhotoFields;
use App\Models\GalleryPhoto;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class GalleryPhotoResource extends Resource
{
    protected static ?string $model = GalleryPhoto::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleGroup;

    protected static ?string $navigationLabel = 'Photo strip';

    protected static ?string $modelLabel = 'strip photo';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                PhotoFields::upload('path', 'gallery')
                    ->required(),
                PhotoFields::alt()
                    ->required(),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('Shown under About Sofya. Drag to change the order; landscape photos take double width.')
            ->columns([
                ImageColumn::make('path')
                    ->label('Photo')
                    ->disk(GalleryPhoto::IMAGE_DISK),
                TextColumn::make('alt')
                    ->label('Description')
                    ->limit(80),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->paginated(false)
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageGalleryPhotos::route('/'),
        ];
    }
}
