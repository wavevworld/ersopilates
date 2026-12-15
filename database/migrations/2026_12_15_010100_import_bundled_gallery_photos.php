<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Moves the photo strip that shipped with the site into the gallery, so Sofya manages those
 * photos in the admin like her own. As a migration it runs once, during the deploy, as the
 * app user and before the new release goes live, so the strip never shows up empty.
 */
return new class extends Migration
{
    /**
     * The bundled strip in its order: file in resources/images and its description.
     */
    private const PHOTOS = [
        'strip-barrel-leg.webp' => 'Sofya extending one leg up over the ladder barrel',
        'strip-reformer-straps.webp' => 'Sofya kneeling on the reformer, pulling the straps',
        'strip-barrel-star.webp' => 'Sofya in a star shape on the ladder barrel',
        'strip-reformer-bridge.webp' => 'Sofya in a bridge on the reformer',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Tests start from an empty gallery, and must not write into the real public disk.
        if (app()->runningUnitTests() || DB::table('gallery_photos')->exists()) {
            return;
        }

        $order = 0;
        $now = now();

        foreach (self::PHOTOS as $file => $alt) {
            $source = resource_path('images/'.$file);
            $size = getimagesize($source);
            $path = 'gallery/'.$file;

            Storage::disk('public')->put($path, (string) file_get_contents($source));

            DB::table('gallery_photos')->insert([
                'path' => $path,
                'alt' => $alt,
                'width' => $size === false ? null : $size[0],
                'height' => $size === false ? null : $size[1],
                'sort_order' => ++$order,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    /**
     * Reverse the migrations: only the imported photos that are still there.
     */
    public function down(): void
    {
        $paths = array_map(fn (string $file): string => 'gallery/'.$file, array_keys(self::PHOTOS));

        DB::table('gallery_photos')->whereIn('path', $paths)->delete();
        Storage::disk('public')->delete($paths);
    }
};
