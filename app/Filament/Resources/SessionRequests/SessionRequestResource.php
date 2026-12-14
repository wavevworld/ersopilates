<?php

namespace App\Filament\Resources\SessionRequests;

use App\Enums\BookingGoal;
use App\Enums\ReferralSource;
use App\Filament\Resources\SessionRequests\Pages\ManageSessionRequests;
use App\Models\SessionRequest;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ViewAction;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class SessionRequestResource extends Resource
{
    protected static ?string $model = SessionRequest::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedInbox;

    protected static ?string $navigationLabel = 'Requests';

    protected static ?int $navigationSort = -1;

    protected static ?string $recordTitleAttribute = 'name';

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = SessionRequest::query()->unhandled()->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('name'),
                TextEntry::make('email')->copyable(),
                TextEntry::make('phone')->placeholder('—')->copyable(),
                TextEntry::make('service.name')->label('Session')->placeholder('Not sure yet'),
                TextEntry::make('goal')->label('What brings them')->placeholder('—'),
                TextEntry::make('referral_source')->label('Heard from')->placeholder('—'),
                TextEntry::make('message')->placeholder('—')->columnSpanFull(),
                TextEntry::make('created_at')->label('Received')->dateTime(),
                TextEntry::make('handled_at')->label('Handled')->dateTime()->placeholder('Not yet'),
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('name')
                    ->description(fn (SessionRequest $record): string => $record->email)
                    ->searchable(['name', 'email']),
                TextColumn::make('service.name')
                    ->label('Session')
                    ->placeholder('Not sure yet'),
                TextColumn::make('goal')
                    ->label('What brings them')
                    ->placeholder('—'),
                TextColumn::make('referral_source')
                    ->label('Heard from')
                    ->placeholder('—'),
                TextColumn::make('created_at')
                    ->label('Received')
                    ->since()
                    ->sortable(),
                IconColumn::make('handled_at')
                    ->label('Handled')
                    ->boolean()
                    ->getStateUsing(fn (SessionRequest $record): bool => $record->handled_at !== null),
            ])
            ->filters([
                TernaryFilter::make('handled')
                    ->placeholder('All requests')
                    ->trueLabel('Handled')
                    ->falseLabel('Not handled')
                    ->default(false)
                    ->queries(
                        true: fn (Builder $query): Builder => $query->whereNotNull('handled_at'),
                        false: fn (Builder $query): Builder => $query->whereNull('handled_at'),
                        blank: fn (Builder $query): Builder => $query,
                    ),
                SelectFilter::make('goal')
                    ->label('What brings them')
                    ->options(BookingGoal::class),
                SelectFilter::make('referral_source')
                    ->label('Heard from')
                    ->options(ReferralSource::class),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('markHandled')
                    ->label('Mark as handled')
                    ->icon(Heroicon::OutlinedCheck)
                    ->visible(fn (SessionRequest $record): bool => $record->handled_at === null)
                    ->action(fn (SessionRequest $record) => $record->markHandled()),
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
            'index' => ManageSessionRequests::route('/'),
        ];
    }
}
