<?php

namespace App\Filament\Auth;

use Filament\Auth\Pages\Login as BaseLogin;
use Illuminate\Support\Str;
use SensitiveParameter;

/**
 * Emails are stored lowercase, so the typed email is lowercased too: "Sofya@…" still signs in.
 * Kept outside Filament/Pages so page discovery does not register it as a panel page.
 */
class Login extends BaseLogin
{
    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function getCredentialsFromFormData(#[SensitiveParameter] array $data): array
    {
        $credentials = parent::getCredentialsFromFormData($data);
        $email = $credentials['email'] ?? '';

        return [
            ...$credentials,
            'email' => is_string($email) ? Str::lower(trim($email)) : $email,
        ];
    }
}
