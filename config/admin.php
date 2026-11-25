<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Admin Panel Access
    |--------------------------------------------------------------------------
    |
    | Comma-separated list of emails allowed to sign in to the Filament panel.
    | Matching is case-insensitive. An empty list denies everyone.
    |
    */

    'emails' => array_values(array_filter(array_map(
        fn (string $email): string => strtolower(trim($email)),
        explode(',', (string) env('ADMIN_EMAILS', '')),
    ))),

];
