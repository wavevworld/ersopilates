<?php

namespace App\Filament\Resources\Services;

use App\Filament\Resources\Services\Pages\ManageServices;
use App\Models\Service;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Support\Str;

class ServiceResource extends Resource
{
    protected static ?string $model = Service::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->required()
                    ->maxLength(255)
                    ->live(onBlur: true)
                    // Follow the name only while the slug was not edited by hand. A name without
                    // Latin letters gives an empty slug, which then has to be typed in.
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $old, ?string $state, string $operation): void {
                        $slug = $get('slug');

                        if ($operation === 'create' && (blank($slug) || $slug === Str::slug((string) $old))) {
                            $set('slug', Str::slug((string) $state));
                        }
                    }),
                TextInput::make('slug')
                    ->helperText('Lowercase letters, numbers and dashes, for example private-session. Used in links, cannot be changed later.')
                    ->required()
                    ->regex('/^[a-z0-9]+(-[a-z0-9]+)*$/')
                    ->maxLength(255)
                    ->unique()
                    ->disabledOn('edit'),
                Textarea::make('description')
                    ->required()
                    ->rows(6)
                    ->columnSpanFull(),
                TextInput::make('price_cents')
                    ->label('Price')
                    ->helperText('Leave empty to hide the price.')
                    ->prefix('$')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(99999.99)
                    ->rule('decimal:0,2')
                    ->formatStateUsing(fn (?int $state): ?float => $state === null ? null : $state / 100)
                    ->dehydrateStateUsing(fn (mixed $state): ?int => is_numeric($state) ? (int) round((float) $state * 100) : null),
                TextInput::make('duration_minutes')
                    ->label('Duration (minutes)')
                    ->required()
                    ->integer()
                    ->minValue(1)
                    ->maxValue(600)
                    ->default(55),
                Toggle::make('is_published')
                    ->label('Published'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->columns([
                TextColumn::make('name')
                    ->searchable(),
                TextColumn::make('price_cents')
                    ->label('Price')
                    ->money('USD', divideBy: 100)
                    ->placeholder('—'),
                TextColumn::make('duration_minutes')
                    ->label('Duration')
                    ->suffix(' min'),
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
            'index' => ManageServices::route('/'),
        ];
    }
}
