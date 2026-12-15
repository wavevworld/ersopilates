<?php

namespace App\Console\Commands;

use App\Models\GalleryPhoto;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Moves the photo strip that shipped with the site into the gallery, so Sofya can manage
 * those photos in the admin like her own. Run once after the deploy that adds the gallery.
 */
#[Signature('site:import-gallery')]
#[Description('Copy the bundled strip photos into the gallery (once, while it is empty)')]
class ImportGalleryPhotos extends Command
{
    /**
     * The bundled strip, in its order: file in resources/images and its description.
     */
    private const PHOTOS = [
        'strip-barrel-leg.webp' => 'Sofya extending one leg up over the ladder barrel',
        'strip-reformer-straps.webp' => 'Sofya kneeling on the reformer, pulling the straps',
        'strip-barrel-star.webp' => 'Sofya in a star shape on the ladder barrel',
        'strip-reformer-bridge.webp' => 'Sofya in a bridge on the reformer',
    ];

    public function handle(): int
    {
        if (GalleryPhoto::query()->exists()) {
            $this->components->warn('The gallery already has photos; nothing imported.');

            return self::SUCCESS;
        }

        DB::transaction(function (): void {
            $order = 0;

            foreach (self::PHOTOS as $file => $alt) {
                $path = 'gallery/'.$file;
                Storage::disk(GalleryPhoto::IMAGE_DISK)->put($path, (string) file_get_contents(resource_path('images/'.$file)));

                GalleryPhoto::query()->create(['path' => $path, 'alt' => $alt, 'sort_order' => ++$order]);
            }
        });

        $this->components->info('Imported '.count(self::PHOTOS).' photos into the gallery.');

        return self::SUCCESS;
    }
}
