<?php

namespace App\Filament\Resources\Studios\Pages;

use App\Filament\Resources\Studios\StudioResource;
use App\Models\Studio;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageStudios extends ManageRecords
{
    protected static string $resource = StudioResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // A new studio goes to the end of the list.
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $max = Studio::query()->max('sort_order');

                    return [...$data, 'sort_order' => (is_numeric($max) ? (int) $max : 0) + 1];
                }),
        ];
    }
}
