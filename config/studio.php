<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Studio Contact Details
    |--------------------------------------------------------------------------
    |
    | Public business details shown on the site and used for structured data.
    | The phone is not published: visitors reach the studio by email or the form.
    |
    */

    'name' => 'ErSo Pilates',
    'instructor' => 'Sofya Ershova',
    'email' => 'sofya.ershova@gmail.com',
    'instagram' => 'https://www.instagram.com/sofyaershova/',

    // The id from youtube.com/watch?v=<id>. Empty hides the video block.
    'youtube_video_id' => null,

    // The town named in the headline and footer; every studio below is in it.
    'city' => 'Hermosa Beach',

    // Studios where sessions take place, in the order they are listed.
    // An optional note is shown under the studio name.
    'locations' => [
        [
            'name' => 'FORM Classical Pilates LA',
            'note' => 'Fully equipped Gratz Pilates studio',
            'street' => '555 Pier Ave #10',
            'city' => 'Hermosa Beach',
            'region' => 'CA',
            'postal_code' => '90254',
            'country' => 'US',
        ],
        [
            'name' => 'The Pilates Room',
            'street' => '3205 Manhattan Ave',
            'city' => 'Hermosa Beach',
            'region' => 'CA',
            'postal_code' => '90254',
            'country' => 'US',
        ],
    ],

];
