<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

/**
 * How a visitor heard about Sofya. Counted in our own database, with no tracking cookies.
 */
enum ReferralSource: string implements HasLabel
{
    case Instagram = 'instagram';
    case GoogleSearch = 'google_search';
    case FriendOrClient = 'friend_or_client';
    case Studio = 'studio';
    case Other = 'other';

    public function getLabel(): string
    {
        return match ($this) {
            self::Instagram => 'Instagram',
            self::GoogleSearch => 'Google search',
            self::FriendOrClient => 'Friend or client',
            self::Studio => 'FORM or The Pilates Room studio',
            self::Other => 'Other',
        };
    }
}
