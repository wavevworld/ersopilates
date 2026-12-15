<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * A fixed place on the landing page that shows one photo. Until Sofya uploads her own,
 * each place shows the photo bundled with the site.
 */
enum PhotoSlot: string implements HasLabel
{
    case Hero = 'hero';
    case Portrait = 'portrait';
    case Sessions = 'sessions';

    public function getLabel(): string
    {
        return match ($this) {
            self::Hero => 'Top of the page',
            self::Portrait => 'About (poster of the studio video)',
            self::Sessions => 'Next to the sessions',
        };
    }

    /**
     * The bundled photo, as a path for Vite::asset().
     */
    public function defaultAsset(): string
    {
        return match ($this) {
            self::Hero => 'resources/images/hero-inversion.webp',
            self::Portrait => 'resources/images/portrait.webp',
            self::Sessions => 'resources/images/barrel-arch.webp',
        };
    }

    public function defaultAlt(): string
    {
        return match ($this) {
            self::Hero => 'Sofya in a vertical inversion over the ladder barrel in a mint-walled studio',
            self::Portrait => 'Portrait of Sofya Ershova in the studio',
            self::Sessions => 'Sofya arching back over the ladder barrel',
        };
    }
}
