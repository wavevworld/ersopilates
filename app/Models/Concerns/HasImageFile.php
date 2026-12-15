<?php

namespace App\Models\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * An uploaded image in the `path` column on the public disk, with its size in `width` and
 * `height` so the page can reserve the space before the image loads.
 */
trait HasImageFile
{
    public const IMAGE_DISK = 'public';

    protected static function bootHasImageFile(): void
    {
        static::saving(function (self $model): void {
            if ($model->isDirty('path')) {
                $model->rememberImageSize();
            }
        });

        // Filament keeps old uploads on disk, so a replaced or deleted file is removed here.
        // After commit: a rolled-back change must not lose a file its row still points to.
        static::updated(function (self $model): void {
            $old = $model->getOriginal('path');

            if ($model->wasChanged('path') && is_string($old)) {
                self::deleteImageAfterCommit($old);
            }
        });

        static::deleted(function (self $model): void {
            if (is_string($model->path)) {
                self::deleteImageAfterCommit($model->path);
            }
        });
    }

    public function imageUrl(): ?string
    {
        return is_string($this->path) ? Storage::disk(self::IMAGE_DISK)->url($this->path) : null;
    }

    private function rememberImageSize(): void
    {
        $size = is_string($this->path)
            ? @getimagesizefromstring((string) Storage::disk(self::IMAGE_DISK)->get($this->path))
            : false;

        $this->width = $size === false ? null : $size[0];
        $this->height = $size === false ? null : $size[1];
    }

    /**
     * Runs at once outside a transaction.
     */
    private static function deleteImageAfterCommit(string $path): void
    {
        DB::afterCommit(fn () => Storage::disk(self::IMAGE_DISK)->delete($path));
    }
}
