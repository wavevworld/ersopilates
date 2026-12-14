@php
    $studio = config('studio');
@endphp

<x-layouts.site
    title="ErSo Pilates | Classical Pilates in Hermosa Beach"
    description="Private classical Pilates sessions with Sofya Ershova in Hermosa Beach: for dancers, athletes, recovery after injury, and pre and post natal clients."
    :og-image="Vite::asset('resources/images/hero-inversion.webp')"
>
    @push('head')
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_THROW_ON_ERROR) !!}</script>
    @endpush

    <div class="bg-wall">
        <header class="wrap flex flex-wrap items-center justify-between gap-x-8 gap-y-3 py-5">
            <a href="{{ route('home') }}" class="font-display text-[1.35rem] font-medium no-underline">{{ $studio['name'] }}</a>
            <nav aria-label="Main" class="flex flex-wrap gap-x-6 gap-y-2 text-[0.95rem]">
                <a href="#about" class="py-1.5 no-underline hover:underline">About</a>
                @if ($services->isNotEmpty())
                    <a href="#sessions" class="py-1.5 no-underline hover:underline">Sessions</a>
                @endif
                @if ($testimonials->isNotEmpty())
                    <a href="#clients" class="py-1.5 no-underline hover:underline">Clients</a>
                @endif
                <a href="#book" class="py-1.5 no-underline hover:underline">Book</a>
            </nav>
        </header>

        <section class="wrap grid items-end gap-[clamp(2rem,5vw,5rem)] pt-[clamp(1.5rem,4vw,3rem)] md:grid-cols-[1.1fr_0.9fr]">
            <div class="grid min-w-0 justify-items-start gap-7 md:self-start md:pt-[clamp(2rem,6vw,5rem)]">
                <h1>Classical Pilates, one to one</h1>
                <p class="max-w-[34rem] text-xl">Private sessions with {{ $studio['instructor'] }} in {{ $studio['city'] }}, for dancers, athletes, people recovering from injury, and anyone who wants to move better.</p>
                <a class="btn" href="#book">Request a session</a>
            </div>
            <div class="arch aspect-[4/5.4] min-w-0">
                <img class="photo object-[50%_60%]" src="{{ Vite::asset('resources/images/hero-inversion.webp') }}" width="1200" height="1680" fetchpriority="high"
                    alt="Sofya in a vertical inversion over the ladder barrel in a mint-walled studio">
            </div>
        </section>
    </div>

    <main>
        @if (filled($studio['youtube_video_id']))
            {{-- Only a local photo loads with the page. The YouTube player, and with it any
                 request to Google, comes on click; without JS the link opens the video on YouTube. --}}
            <section aria-label="Video" class="wrap pt-[clamp(3rem,7vw,6rem)]">
                <div class="relative aspect-video overflow-hidden rounded-[1.5rem] bg-ink">
                    <a href="https://www.youtube.com/watch?v={{ $studio['youtube_video_id'] }}" data-youtube="{{ $studio['youtube_video_id'] }}"
                        class="group block h-full" aria-label="Play the video">
                        <img class="photo object-[50%_35%] opacity-90 transition-opacity group-hover:opacity-100" src="{{ Vite::asset('resources/images/barrel-arch.webp') }}"
                            width="1200" height="1680" loading="lazy" alt="">
                        <span class="absolute inset-0 grid place-items-center">
                            <span class="grid size-20 place-items-center rounded-full bg-floor/90 transition-transform group-hover:scale-105">
                                <svg viewBox="0 0 24 24" class="ml-1 size-8 fill-ink" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            </span>
                        </span>
                    </a>
                </div>
            </section>
        @endif

        <section id="about" class="band">
            <div class="wrap">
                <div class="grid items-center gap-[clamp(2rem,6vw,6rem)] md:grid-cols-[0.8fr_1.2fr]">
                    {{-- The portrait is the poster of a silent clip that plays only on request; preload="none"
                         keeps the page load at the photo. The play button stays hidden until app.js can run it. --}}
                    <div class="arch relative aspect-[4/5] min-w-0">
                        <video class="photo object-[70%_20%]" data-on-demand muted loop playsinline preload="none" width="720" height="900"
                            poster="{{ Vite::asset('resources/images/portrait.webp') }}" role="img" aria-label="Portrait of Sofya Ershova in the studio">
                            <source src="{{ asset('videos/sofya-teaching.mp4') }}" type="video/mp4">
                        </video>
                        <button type="button" data-play hidden aria-label="Play the video"
                            class="absolute bottom-5 left-5 grid size-12 place-items-center rounded-full bg-floor/90 transition-transform hover:scale-105">
                            <svg viewBox="0 0 24 24" class="ml-0.5 size-5 fill-ink" data-icon="play" aria-hidden="true"><path d="M8 5v14l11-7z"/></svg>
                            <svg viewBox="0 0 24 24" class="size-5 fill-ink" data-icon="pause" hidden aria-hidden="true"><path d="M7 5h4v14H7zM13 5h4v14h-4z"/></svg>
                        </button>
                    </div>
                    <div class="grid min-w-0 gap-5">
                        <h2>About Sofya</h2>
                        <p class="max-w-[38rem]">Sofya is a Romana Pilates International certified Pilates instructor offering instruction in Los Angeles, California.</p>
                        <p class="max-w-[38rem]">Sofya was born in Vladivostok, Russia, where she received extensive dance training. While dancing professionally in New York City, she discovered Pilates and was immediately drawn to the method's emphasis on the mind-body connection and quality of movement.</p>
                        <p class="max-w-[38rem]">For over a decade, Sofya worked with award-winning ballet dancers and rhythmic gymnasts in NYC, incorporating Pilates into her teaching to enhance performance and strengthen both body and mind. She then transitioned her focus to post-rehabilitation clientele, working with clients in Los Angeles experiencing chronic pain, nerve damage, muscle atrophy, joint conditions, and various post-treatment needs. Witnessing her clients' transformations through Pilates is a source of great joy for Sofya.</p>
                        <p class="max-w-[38rem]">Sofya's Pilates training includes a comprehensive classical program at Romana Pilates International, WHP, Pilates for dancers (Basi Pilates), prenatal and postpartum Pilates, and Functional Range Conditioning (FRC). She continues her education under Master Instructor Trish Garland, personally chosen by Romana Kryzanowska, a leading disciple of Joseph Pilates.</p>
                        {{-- Sofya's own words, from her Instagram. --}}
                        <blockquote class="max-w-[38rem] border-l-2 border-maple pl-5 text-xl">“The pursuit of mastery, the mind-body connection, and the teacher-student bond are the key elements of Classical Pilates.”</blockquote>
                        <p class="max-w-[38rem] text-[0.95rem] text-soft">Featured by <a href="https://www.instagram.com/gratz_pilates/p/DMxyPR0MkjJ/" target="_blank" rel="noopener" class="underline">Gratz Pilates</a>, teaching the Teaser on the Spine Corrector with Trish Garland.</p>
                        <p class="max-w-[38rem]"><a href="{{ $studio['instagram'] }}" target="_blank" rel="noopener">See Sofya teach on Instagram</a></p>
                    </div>
                </div>
                {{-- Three portrait photos and one landscape photo twice as wide share one row height; on phones the landscape one takes its own row. --}}
                <div class="mt-[clamp(3rem,6vw,5rem)] grid grid-cols-3 gap-3 md:grid-cols-[1fr_1fr_1fr_2fr]">
                    @foreach ([
                        ['strip-barrel-leg', 900, 1200, 'Sofya extending one leg up over the ladder barrel'],
                        ['strip-reformer-straps', 900, 1200, 'Sofya kneeling on the reformer, pulling the straps'],
                        ['strip-barrel-star', 900, 1200, 'Sofya in a star shape on the ladder barrel'],
                        ['strip-reformer-bridge', 1200, 800, 'Sofya in a bridge on the reformer'],
                    ] as [$image, $width, $height, $alt])
                        <img class="{{ $width > $height ? 'col-span-3 md:col-span-1 aspect-[3/2]' : 'aspect-[3/4]' }} h-full w-full rounded-[1rem] object-cover"
                            src="{{ Vite::asset("resources/images/$image.webp") }}" width="{{ $width }}" height="{{ $height }}" loading="lazy" alt="{{ $alt }}">
                    @endforeach
                </div>
            </div>
        </section>

        @if ($services->isNotEmpty())
            <section id="sessions" class="band bg-wall">
                <div class="wrap">
                    <h2>Sessions</h2>
                    <p class="mt-5 max-w-[42rem] text-xl">The Classical Pilates method of body conditioning is an exercise system focused on improving flexibility, strength, and balance for the whole body. It is a series of controlled, systematic movements coupled with focused breathing patterns that engage your body, mind, and spirit.</p>
                    <div class="mt-10 grid items-start gap-[clamp(2rem,6vw,6rem)] md:grid-cols-[1.25fr_0.75fr]">
                        <ul class="min-w-0">
                            @foreach ($services as $service)
                                <li id="session-{{ $service->slug }}" class="grid gap-x-8 gap-y-2 border-t border-line py-6 last:border-b sm:grid-cols-[14rem_minmax(0,1fr)]">
                                    <div>
                                        <h3>{{ $service->name }}</h3>
                                        <p class="mt-1 text-soft">
                                            @if ($service->price_cents !== null)
                                                <span data-price>{{ Number::currency($service->price_cents / 100, 'USD') }}</span> ·
                                            @endif
                                            {{ $service->duration_minutes }} min
                                        </p>
                                    </div>
                                    <p class="min-w-0">{{ $service->description }}</p>
                                </li>
                            @endforeach
                        </ul>
                        <div class="arch hidden aspect-[3/4.2] min-w-0 md:block">
                            <img class="photo" src="{{ Vite::asset('resources/images/barrel-arch.webp') }}" width="1200" height="1680" loading="lazy"
                                alt="Sofya arching back over the ladder barrel">
                        </div>
                    </div>
                    <p class="mt-10"><a class="btn" href="#book">Request a session</a></p>
                </div>
            </section>
        @endif

        @if ($testimonials->isNotEmpty())
            <section id="clients" class="band">
                <div class="wrap">
                    <h2>What clients say</h2>
                    <div class="mt-10 grid gap-[clamp(1.5rem,4vw,3.5rem)] md:grid-cols-3">
                        @foreach ($testimonials as $testimonial)
                            <figure class="grid min-w-0 content-between gap-4">
                                <blockquote class="font-display text-[1.2rem] leading-relaxed font-light">“{{ $testimonial->quote }}”</blockquote>
                                <figcaption class="flex items-center gap-3 text-soft">
                                    @if ($testimonial->photo_url)
                                        {{-- The name next to it already says who it is, so the photo needs no alt text. --}}
                                        <img class="size-12 shrink-0 rounded-full object-cover" src="{{ $testimonial->photo_url }}" width="48" height="48" loading="lazy" alt="">
                                    @endif
                                    <span>{{ $testimonial->author_name }}@if ($testimonial->author_role), {{ $testimonial->author_role }}@endif</span>
                                </figcaption>
                            </figure>
                        @endforeach
                    </div>
                    <p class="mt-10"><a class="btn" href="#book">Request a session</a></p>
                </div>
            </section>
        @endif

        <section id="book" class="band bg-maple">
            <div class="wrap grid gap-[clamp(2rem,6vw,6rem)] md:grid-cols-[0.85fr_1.15fr]">
                <div class="min-w-0">
                <h2>Request a session</h2>
                <p class="mt-4">Sofya usually replies within a day.</p>
                <dl class="mt-8 grid gap-y-5">
                    <div class="min-w-0">
                        <dt class="text-[0.95rem] font-semibold">Email</dt>
                        <dd class="[overflow-wrap:anywhere]"><a href="mailto:{{ $studio['email'] }}">{{ $studio['email'] }}</a></dd>
                    </div>
                    <div class="min-w-0">
                        <dt class="text-[0.95rem] font-semibold">Studios</dt>
                        <dd>
                            <ul class="grid gap-3">
                                @foreach ($locations as $location)
                                    @php($line = "{$location['street']}, {$location['city']}, {$location['region']} {$location['postal_code']}")
                                    <li><span class="block font-medium">{{ $location['name'] }}</span><a href="https://www.google.com/maps/search/?api=1&amp;query={{ urlencode($location['name'].', '.$line) }}" target="_blank" rel="noopener">{{ $line }}</a></li>
                                @endforeach
                            </ul>
                        </dd>
                    </div>
                </dl>
                </div>

                <form method="POST" action="{{ route('session-requests.store') }}" class="grid min-w-0 content-start gap-[1.1rem] sm:grid-cols-2" novalidate>
                    @csrf
                    {{-- Keep the original token after a validation error, so a quick fix is not mistaken for a bot. --}}
                    @php($previousToken = old('rendered_at'))
                    <input type="hidden" name="rendered_at" value="{{ is_string($previousToken) && ! $errors->has('form_expired') ? $previousToken : Crypt::encryptString((string) now()->getTimestamp()) }}">
                    <div class="absolute -left-[9999px]" aria-hidden="true">
                        <label for="f-website">Leave this field empty</label>
                        <input id="f-website" name="website" type="text" tabindex="-1" autocomplete="off">
                    </div>

                    @if (session('session_request_sent'))
                        <p class="rounded-md bg-floor p-4 font-medium sm:col-span-2" role="status">Thank you. Sofya will get back to you soon, usually within a day.</p>
                    @endif

                    @foreach ([['name', 'Name', 'text', 'name', true], ['email', 'Email', 'email', 'email', true], ['phone', 'Phone (optional)', 'tel', 'tel', false]] as [$field, $label, $type, $autocomplete, $required])
                        <div class="grid min-w-0 gap-1.5 {{ $field === 'phone' ? 'sm:col-span-2' : '' }}">
                            <label for="f-{{ $field }}" class="text-[0.95rem] font-semibold">{{ $label }}</label>
                            <input id="f-{{ $field }}" name="{{ $field }}" type="{{ $type }}" autocomplete="{{ $autocomplete }}" value="{{ old($field) }}" @required($required)
                                @error($field) aria-invalid="true" aria-describedby="f-{{ $field }}-error" @enderror
                                class="w-full rounded-md border border-ink bg-floor px-3.5 py-3">
                            @error($field)<p id="f-{{ $field }}-error" class="text-[0.95rem] font-medium">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <div class="grid min-w-0 gap-1.5 sm:col-span-2">
                        <label for="f-service" class="text-[0.95rem] font-semibold">Session</label>
                        <select id="f-service" name="service_id" class="w-full rounded-md border border-ink bg-floor px-3.5 py-3"
                            @error('service_id') aria-invalid="true" aria-describedby="f-service-error" @enderror>
                            <option value="">Not sure yet</option>
                            @foreach ($services as $service)
                                <option value="{{ $service->id }}" @selected((string) old('service_id') === (string) $service->id)>{{ $service->name }}</option>
                            @endforeach
                        </select>
                        @error('service_id')<p id="f-service-error" class="text-[0.95rem] font-medium">{{ $message }}</p>@enderror
                    </div>

                    {{-- Two optional questions: they tell Sofya who the site brings in, without tracking anyone. --}}
                    @foreach ([['goal', 'What brings you to Pilates? (optional)', \App\Enums\BookingGoal::cases()], ['referral_source', 'How did you hear about Sofya? (optional)', \App\Enums\ReferralSource::cases()]] as [$field, $label, $options])
                        <div class="grid min-w-0 content-start gap-1.5">
                            <label for="f-{{ $field }}" class="text-[0.95rem] font-semibold">{{ $label }}</label>
                            <select id="f-{{ $field }}" name="{{ $field }}" class="w-full rounded-md border border-ink bg-floor px-3.5 py-3"
                                @error($field) aria-invalid="true" aria-describedby="f-{{ $field }}-error" @enderror>
                                <option value="">Choose one</option>
                                @foreach ($options as $option)
                                    <option value="{{ $option->value }}" @selected(old($field) === $option->value)>{{ $option->getLabel() }}</option>
                                @endforeach
                            </select>
                            @error($field)<p id="f-{{ $field }}-error" class="text-[0.95rem] font-medium">{{ $message }}</p>@enderror
                        </div>
                    @endforeach

                    <div class="grid min-w-0 gap-1.5 sm:col-span-2">
                        <label for="f-message" class="text-[0.95rem] font-semibold">Your goals, and when you are free</label>
                        <textarea id="f-message" name="message" rows="5" class="w-full resize-y rounded-md border border-ink bg-floor px-3.5 py-3"
                            @error('message') aria-invalid="true" aria-describedby="f-message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message')<p id="f-message-error" class="text-[0.95rem] font-medium">{{ $message }}</p>@enderror
                    </div>

                    @foreach (['too_fast', 'form_expired', 'rate_limited'] as $formError)
                        @error($formError)<p class="font-medium sm:col-span-2" role="alert">{{ $message }}</p>@enderror
                    @endforeach

                    <div class="sm:col-span-2"><button type="submit" class="btn cursor-pointer">Send request</button></div>
                </form>
            </div>
        </section>
    </main>

    <footer class="wrap flex flex-wrap justify-between gap-x-8 gap-y-3 py-8 text-[0.95rem]">
        <span>{{ $studio['name'] }}, {{ $studio['city'] }}</span>
        <a href="{{ $studio['instagram'] }}">Instagram</a>
    </footer>
</x-layouts.site>
