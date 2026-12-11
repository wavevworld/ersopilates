<?php

namespace App\Models;

use Database\Factories\TestimonialFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

#[Fillable(['author_name', 'author_role', 'photo_path', 'quote', 'sort_order', 'is_published'])]
class Testimonial extends Model
{
    /** @use HasFactory<TestimonialFactory> */
    use HasFactory;

    public const PHOTO_DISK = 'public';

    /**
     * Filament keeps old uploads on disk, so a replaced or deleted photo is removed here.
     * After commit: a rolled-back change must not lose a file its row still points to.
     */
    protected static function booted(): void
    {
        static::updated(function (self $testimonial): void {
            $old = $testimonial->getOriginal('photo_path');

            if ($testimonial->wasChanged('photo_path') && is_string($old)) {
                self::deletePhotoAfterCommit($old);
            }
        });

        static::deleted(function (self $testimonial): void {
            if ($testimonial->photo_path !== null) {
                self::deletePhotoAfterCommit($testimonial->photo_path);
            }
        });
    }

    /**
     * Runs at once outside a transaction.
     */
    private static function deletePhotoAfterCommit(string $path): void
    {
        DB::afterCommit(fn () => Storage::disk(self::PHOTO_DISK)->delete($path));
    }

    /**
     * @return Attribute<string|null, never>
     */
    protected function photoUrl(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->photo_path === null
            ? null
            : Storage::disk(self::PHOTO_DISK)->url($this->photo_path));
    }

    /**
     * @param  Builder<self>  $query
     */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_published', true);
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
            'sort_order' => 'integer',
            'is_published' => 'boolean',
        ];
    }
}
