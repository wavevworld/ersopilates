<?php

/*
|--------------------------------------------------------------------------
| Livewire
|--------------------------------------------------------------------------
|
| Only what differs from Livewire's defaults; the rest comes from the package.
|
*/

return [

    // Uploads in the admin go through Livewire's temporary upload first. Its default limit
    // of 12 MB is too small for the studio clip (50 MB), and a phone needs more than the
    // default 5 minutes to send that much. The server limits (nginx, PHP) are set to 64 MB.
    'temporary_file_upload' => [
        'disk' => env('LIVEWIRE_TEMPORARY_FILE_UPLOAD_DISK'),
        'rules' => ['required', 'file', 'max:51200'],
        'directory' => null,
        'middleware' => null,
        'preview_mimes' => [
            'png', 'gif', 'bmp', 'svg', 'wav', 'mp4',
            'mov', 'avi', 'wmv', 'mp3', 'm4a',
            'jpg', 'jpeg', 'mpga', 'webp', 'wma',
        ],
        'max_upload_time' => 15,
        'cleanup' => true,
    ],

];
