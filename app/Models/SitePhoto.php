<?php

namespace App\Models;

use App\Enums\PhotoSlot;
use App\Models\Concerns\HasImageFile;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Vite;

/**
 * The photo in one fixed place of the page. The admin page adds a row for every slot; a
 * missing row or an empty path means the bundled photo is shown.
 *
 * @property PhotoSlot $slot
 * @property string|null $path
 * @property string|null $alt
 * @property int|null $width
 * @property int|null $height
 */
#[Fillable(['path', 'alt'])]
class SitePhoto extends Model
{
    use HasImageFile;

    /**
     * One photo per slot, falling back to the bundled photo for a slot without a row.
     *
     * @return array<string, self>
     */
    public static function bySlot(): array
    {
        $photos = self::query()->get()->keyBy(fn (self $photo): string => $photo->slot->value);

        $bySlot = [];

        foreach (PhotoSlot::cases() as $slot) {
            $photo = $photos->get($slot->value);

            if ($photo === null) {
                $photo = new self;
                $photo->slot = $slot;
            }

            $bySlot[$slot->value] = $photo;
        }

        return $bySlot;
    }

    /**
     * Adds a row for every slot that has none yet. A migration must not add it: deploy.sh
     * migrates while the previous release still serves, and its enum has no such case.
     */
    public static function ensureSlots(): void
    {
        $now = now();

        self::query()->insertOrIgnore(array_map(
            fn (PhotoSlot $slot): array => ['slot' => $slot->value, 'created_at' => $now, 'updated_at' => $now],
            PhotoSlot::cases(),
        ));
    }

    public function url(): string
    {
        return $this->imageUrl() ?? Vite::asset($this->slot->defaultAsset());
    }

    public function altText(): string
    {
        return is_string($this->path) && filled($this->alt) ? $this->alt : $this->slot->defaultAlt();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'slot' => PhotoSlot::class,
            'width' => 'integer',
            'height' => 'integer',
        ];
    }
}
