<?php

namespace Database\Seeders;

use App\Models\Testimonial;
use Illuminate\Database\Seeder;

class TestimonialSeeder extends Seeder
{
    /**
     * Seeds the testimonials from the old site into an empty table only, so testimonials
     * edited or deleted in the admin panel never change or come back.
     */
    public function run(): void
    {
        if (Testimonial::query()->exists()) {
            return;
        }

        foreach ($this->testimonials() as $index => $testimonial) {
            Testimonial::query()->create([...$testimonial, 'sort_order' => $index + 1, 'is_published' => true]);
        }
    }

    /**
     * @return list<array{author_name: string, quote: string}>
     */
    private function testimonials(): array
    {
        return [
            [
                'author_name' => 'Chris L.',
                'quote' => 'As a clinical therapist with lifelong neck and back pain, I highly recommend Sofya for classical Pilates training. Initially unsure about Pilates, her amazing personality and energy made me feel comfortable, motivated, and excited to learn, improving my flexibility and strength.',
            ],
            [
                'author_name' => 'Miguel S.',
                'quote' => 'The relentless grind of long office hours had taken its toll, leaving my lower back screaming in agony and my posture resembling a question mark. Enter Sofya, a Pilates guru whose wisdom and guidance would reshape my very being. With her expert tutelage, I embarked on a transformative journey. Each session was a battle against my own limitations, but slowly and steadily, I emerged pain-free and with a renewed vitality thanks to her.',
            ],
            [
                'author_name' => 'Jaylen B.',
                'quote' => 'As a former collegiate athlete, I understand the demands we put on our bodies. Years of competitive sports and a demanding tech career left me with chronic back and joint pain that was seriously hindering my performance. Pilates with Sofya has been a game-changer. Her deep understanding of athletic movement and body mechanics allowed her to create a personalized plan that not only healed my injuries but also improved my strength, flexibility, and overall athleticism. If you\'re an athlete looking to optimize your performance, prevent injuries, or recover from existing ones, I highly recommend Sofya. She\'s the secret weapon every athlete needs.',
            ],
        ];
    }
}
