<?php

namespace App\Models;

use App\Models\Concerns\HasImageFile;
use Database\Factories\GalleryPhotoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A photo in the strip under the about section.
 *
 * @property string $path
 * @property string $alt
 * @property int|null $width
 * @property int|null $height
 * @property int $sort_order
 */
#[Fillable(['path', 'alt', 'sort_order'])]
class GalleryPhoto extends Model
{
    /** @use HasFactory<GalleryPhotoFactory> */
    use HasFactory;

    use HasImageFile;

    /**
     * Landscape photos take twice the width of portrait ones in the strip.
     */
    public function isLandscape(): bool
    {
        return $this->width !== null && $this->height !== null && $this->width > $this->height;
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function ordered(Builder $query): void
    {
        $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'width' => 'integer',
            'height' => 'integer',
            'sort_order' => 'integer',
        ];
    }
}
