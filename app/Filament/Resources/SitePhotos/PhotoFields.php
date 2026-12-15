<?php

namespace App\Filament\Resources\SitePhotos;

use App\Models\SitePhoto;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\TextInput;

/**
 * The upload and description fields shared by page photos and the gallery.
 */
final class PhotoFields
{
    /**
     * Shrunk in the browser so the longer side is at most 1600 px: a phone photo of several
     * MB reaches the server small. No SVG: it can carry scripts.
     */
    public static function upload(string $name, string $directory): FileUpload
    {
        return FileUpload::make($name)
            ->label('Photo')
            ->image()
            ->automaticallyResizeImagesMode('contain')
            ->automaticallyResizeImagesToWidth('1600')
            ->automaticallyResizeImagesToHeight('1600')
            ->automaticallyUpscaleImagesWhenResizing(false)
            ->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
            ->maxSize(10240)
            ->disk(SitePhoto::IMAGE_DISK)
            ->directory($directory)
            ->visibility('public');
    }

    public static function alt(): TextInput
    {
        return TextInput::make('alt')
            ->label('Description')
            ->helperText('What the photo shows, for people who cannot see it and for Google.')
            ->maxLength(255);
    }
}
