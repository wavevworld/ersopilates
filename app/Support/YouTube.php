<?php

namespace App\Support;

/**
 * Reads the video id out of whatever YouTube link Sofya pastes.
 */
final class YouTube
{
    private const ID = '[A-Za-z0-9_-]{11}';

    /**
     * Accepts watch?v=, youtu.be/, shorts/, embed/ and live/ links, or a bare id.
     */
    public static function idFrom(string $input): ?string
    {
        $input = trim($input);

        if (preg_match('/^'.self::ID.'$/', $input) === 1) {
            return $input;
        }

        $parts = parse_url($input);

        if ($parts === false || ! isset($parts['host'])) {
            return null;
        }

        $host = strtolower(preg_replace('/^(www\.|m\.)/i', '', $parts['host']) ?? '');
        $path = $parts['path'] ?? '';

        if ($host === 'youtu.be') {
            return self::match('#^/('.self::ID.')/?$#', $path);
        }

        if ($host !== 'youtube.com' && $host !== 'youtube-nocookie.com') {
            return null;
        }

        if ($path === '/watch') {
            parse_str($parts['query'] ?? '', $query);
            $id = $query['v'] ?? null;

            return is_string($id) ? self::match('/^('.self::ID.')$/', $id) : null;
        }

        return self::match('#^/(?:shorts|embed|live)/('.self::ID.')/?$#', $path);
    }

    private static function match(string $pattern, string $subject): ?string
    {
        return preg_match($pattern, $subject, $matches) === 1 ? $matches[1] : null;
    }
}
