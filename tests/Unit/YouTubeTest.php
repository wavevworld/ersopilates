<?php

use App\Support\YouTube;

it('reads the video id from any youtube link', function (string $input) {
    expect(YouTube::idFrom($input))->toBe('abc123XYZ_-');
})->with([
    'bare id' => 'abc123XYZ_-',
    'watch' => 'https://www.youtube.com/watch?v=abc123XYZ_-',
    'watch with more params' => 'https://youtube.com/watch?feature=share&v=abc123XYZ_-&t=42s',
    'mobile' => 'https://m.youtube.com/watch?v=abc123XYZ_-',
    'short link' => 'https://youtu.be/abc123XYZ_-?si=xyz',
    'shorts' => 'https://www.youtube.com/shorts/abc123XYZ_-',
    'embed' => 'https://www.youtube-nocookie.com/embed/abc123XYZ_-',
    'live' => 'https://www.youtube.com/live/abc123XYZ_-',
    'spaces around' => '  https://youtu.be/abc123XYZ_-  ',
]);

it('rejects anything that is not a youtube video', function (string $input) {
    expect(YouTube::idFrom($input))->toBeNull();
})->with([
    'other site' => 'https://vimeo.com/abc123XYZ_-',
    'look-alike host' => 'https://youtube.com.evil.example/watch?v=abc123XYZ_-',
    'channel' => 'https://www.youtube.com/@sofyaershova',
    'too short id' => 'https://youtu.be/abc123',
    'id with a bad character' => 'abc123XYZ_!',
    'empty' => '',
]);
