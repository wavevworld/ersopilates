<?php

namespace App\Filament\Resources\SitePhotos\Pages;

use App\Filament\Resources\SitePhotos\SitePhotoResource;
use App\Models\SitePhoto;
use Filament\Resources\Pages\ManageRecords;

class ManageSitePhotos extends ManageRecords
{
    protected static string $resource = SitePhotoResource::class;

    public function mount(): void
    {
        SitePhoto::ensureSlots();

        parent::mount();
    }
}
