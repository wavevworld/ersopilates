<?php

namespace App\Filament\Resources\Studios;

use App\Filament\Resources\Studios\Pages\ManageStudios;
use App\Models\Studio;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class StudioResource extends Resource
{
    protected static ?string $model = Studio::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255),
                TextInput::make('note')
                    ->helperText('Optional, shown under the name.')
                    ->maxLength(255),
                TextInput::make('street')
                    ->required()
                    ->maxLength(255),
                TextInput::make('city')
                    ->required()
                    ->default('Hermosa Beach')
                    ->maxLength(255),
                TextInput::make('region')
                    ->label('State')
                    ->required()
                    ->default('CA')
                    ->maxLength(255),
                TextInput::make('postal_code')
                    ->label('ZIP code')
                    ->required()
                    ->maxLength(20),
                TextInput::make('country')
                    ->helperText('Two-letter code, e.g. US.')
                    ->required()
                    ->default('US')
                    ->length(2),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->description('Listed under "Request a session". Drag to change the order; the first one is the main address for Google.')
            ->columns([
                TextColumn::make('name'),
                TextColumn::make('street'),
                TextColumn::make('city'),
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
            'index' => ManageStudios::route('/'),
        ];
    }
}
