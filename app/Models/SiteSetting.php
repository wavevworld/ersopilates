<?php

namespace App\Models;

use App\Enums\Setting;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * One editable value of the site. A missing row and an empty value both mean "not set".
 *
 * @property Setting $key
 * @property string|null $value
 */
#[Fillable(['key', 'value'])]
class SiteSetting extends Model
{
    public static function get(Setting $key): ?string
    {
        $value = self::query()->where('key', $key)->value('value');

        return is_string($value) && $value !== '' ? $value : null;
    }

    /**
     * Every setting, with its default where it is empty, in one query.
     *
     * @return array<string, string|null>
     */
    public static function withDefaults(): array
    {
        $stored = self::query()->pluck('value', 'key');

        $values = [];

        foreach (Setting::cases() as $key) {
            $value = $stored->get($key->value);
            $values[$key->value] = is_string($value) && $value !== '' ? $value : $key->default();
        }

        return $values;
    }

    public static function put(Setting $key, ?string $value): void
    {
        self::query()->updateOrCreate(['key' => $key], ['value' => $value === '' ? null : $value]);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'key' => Setting::class,
        ];
    }
}
