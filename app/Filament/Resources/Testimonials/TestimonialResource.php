<?php

namespace App\Filament\Resources\Testimonials;

use App\Filament\Resources\Testimonials\Pages\ManageTestimonials;
use App\Models\Testimonial;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

class TestimonialResource extends Resource
{
    protected static ?string $model = Testimonial::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleLeftRight;

    protected static ?string $recordTitleAttribute = 'author_name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('author_name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('author_role')
                    ->label('Author role')
                    ->helperText('Optional, e.g. "former collegiate athlete".')
                    ->maxLength(255),
                // Cropped to a square and shrunk to 400 px in the browser, so a phone photo of
                // several MB reaches the server small. No SVG: it can carry scripts.
                FileUpload::make('photo_path')
                    ->label('Photo')
                    ->helperText('Optional. Only with the client\'s consent.')
                    ->avatar()
                    ->automaticallyResizeImagesToWidth('400')
                    ->automaticallyResizeImagesToHeight('400')
                    ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                    ->maxSize(5120)
                    ->disk(Testimonial::PHOTO_DISK)
                    ->directory('testimonials')
                    ->visibility('public'),
                Textarea::make('quote')
                    ->required()
                    ->rows(6)
                    ->columnSpanFull(),
                Toggle::make('is_published')
                    ->label('Published'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('author_name')
            ->columns([
                ImageColumn::make('photo_path')
                    ->label('Photo')
                    ->disk(Testimonial::PHOTO_DISK)
                    ->circular(),
                TextColumn::make('author_name')
                    ->description(fn (Testimonial $record): ?string => $record->author_role)
                    ->searchable(),
                TextColumn::make('quote')
                    ->limit(80),
                ToggleColumn::make('is_published')
                    ->label('Published'),
            ])
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageTestimonials::route('/'),
        ];
    }
}
