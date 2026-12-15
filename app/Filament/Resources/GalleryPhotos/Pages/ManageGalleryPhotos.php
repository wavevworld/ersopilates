<?php

namespace App\Filament\Resources\GalleryPhotos\Pages;

use App\Filament\Resources\GalleryPhotos\GalleryPhotoResource;
use App\Models\GalleryPhoto;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageGalleryPhotos extends ManageRecords
{
    protected static string $resource = GalleryPhotoResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // A new photo goes to the end of the strip.
            CreateAction::make()
                ->mutateDataUsing(function (array $data): array {
                    $max = GalleryPhoto::query()->max('sort_order');

                    return [...$data, 'sort_order' => (is_numeric($max) ? (int) $max : 0) + 1];
                }),
        ];
    }
}
