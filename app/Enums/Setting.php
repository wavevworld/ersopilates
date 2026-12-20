<?php

namespace App\Enums;

use Illuminate\Support\Facades\Config;

/**
 * A value of the site that Sofya edits in the admin, stored in site_settings.
 */
enum Setting: string
{
    // Path on the public disk of the short clip in the about portrait.
    case StudioClip = 'studio_clip';

    // The id from youtube.com/watch?v=<id>; empty hides the video block.
    case YouTubeVideoId = 'youtube_video_id';

    case HeroHeadline = 'hero_headline';
    case HeroSubheading = 'hero_subheading';

    // Paragraphs separated by an empty line.
    case About = 'about';

    // Sofya's own words, from her Instagram; the page adds the quotation marks.
    case AboutQuote = 'about_quote';

    case SessionsIntro = 'sessions_intro';
    case ReplyPromise = 'reply_promise';

    // Shown on the page only; session requests still go to studio.email from the config,
    // so a typo here cannot lose them.
    case PublicEmail = 'public_email';

    case InstagramUrl = 'instagram_url';

    /**
     * What the site shows while the setting is empty.
     */
    public function default(): ?string
    {
        return match ($this) {
            self::StudioClip, self::YouTubeVideoId => null,
            self::HeroHeadline => 'Classical Pilates, one to one',
            self::HeroSubheading => 'Private sessions with Sofya Ershova in Hermosa Beach, for dancers, athletes, people recovering from injury, and anyone who wants to move better.',
            self::About => implode("\n\n", [
                'Sofya is a Romana Pilates International certified Pilates instructor offering instruction in Los Angeles, California.',
                "Sofya was born in Vladivostok, Russia, where she received extensive dance training. While dancing professionally in New York City, she discovered Pilates and was immediately drawn to the method's emphasis on the mind-body connection and quality of movement.",
                "For over a decade, Sofya worked with award-winning ballet dancers and rhythmic gymnasts in NYC, incorporating Pilates into her teaching to enhance performance and strengthen both body and mind. She then transitioned her focus to post-rehabilitation clientele, working with clients in Los Angeles experiencing chronic pain, nerve damage, muscle atrophy, joint conditions, and various post-treatment needs. Witnessing her clients' transformations through Pilates is a source of great joy for Sofya.",
                "Sofya's Pilates training includes a comprehensive classical program at Romana Pilates International, WHP, Pilates for dancers (Basi Pilates), prenatal and postpartum Pilates, and Functional Range Conditioning (FRC). She continues her education under Master Instructor Trish Garland, personally chosen by Romana Kryzanowska, a leading disciple of Joseph Pilates.",
            ]),
            self::AboutQuote => 'The pursuit of mastery, the mind-body connection, and the teacher-student bond are the key elements of Classical Pilates.',
            self::SessionsIntro => 'The Classical Pilates method of body conditioning is an exercise system focused on improving flexibility, strength, and balance for the whole body. It is a series of controlled, systematic movements coupled with focused breathing patterns that engage your body, mind, and spirit.',
            self::ReplyPromise => 'Sofya usually replies within a day.',
            self::PublicEmail => Config::string('studio.email'),
            self::InstagramUrl => Config::string('studio.instagram'),
        };
    }
}
