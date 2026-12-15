<?php

namespace App\Enums;

/**
 * A value of the site that Sofya edits in the admin, stored in site_settings.
 */
enum Setting: string
{
    // Path on the public disk of the short clip in the about portrait.
    case StudioClip = 'studio_clip';

    // The id from youtube.com/watch?v=<id>; empty hides the video block.
    case YouTubeVideoId = 'youtube_video_id';
}
