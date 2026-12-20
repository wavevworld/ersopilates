<?php

namespace App\Models;

use Database\Factories\StudioFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A studio where sessions take place. The first one is the main address for search engines.
 *
 * @property string $name
 * @property string|null $note
 * @property string $street
 * @property string $city
 * @property string $region
 * @property string $postal_code
 * @property string $country
 * @property int $sort_order
 */
#[Fillable(['name', 'note', 'street', 'city', 'region', 'postal_code', 'country', 'sort_order'])]
class Studio extends Model
{
    /** @use HasFactory<StudioFactory> */
    use HasFactory;

    public function addressLine(): string
    {
        return "{$this->street}, {$this->city}, {$this->region} {$this->postal_code}";
    }

    public function mapsUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.urlencode($this->name.', '.$this->addressLine());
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
        ];
    }
}
