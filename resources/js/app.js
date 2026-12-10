// Let Vite fingerprint the images Blade references through Vite::asset().
// Imported as URLs so the bundler keeps them; the module itself ships no image data.
import.meta.glob('../images/**', { eager: true, query: '?url', import: 'default' });

// Play silent ambient videos only while they are on screen, and never for visitors who
// ask the system for reduced motion: they keep the poster.
const ambientVideos = document.querySelectorAll('video[data-ambient]');

if (ambientVideos.length > 0 && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const observer = new IntersectionObserver((entries) => {
        for (const { target, isIntersecting } of entries) {
            if (isIntersecting) {
                // A blocked autoplay (e.g. iOS low power mode) leaves the poster; nothing to handle.
                target.play().catch(() => {});
            } else {
                target.pause();
            }
        }
    }, { threshold: 0.25 });

    ambientVideos.forEach((video) => observer.observe(video));
}

// Swap the video poster for the YouTube player on click. A modified click (new tab,
// new window) keeps the plain link behaviour.
document.addEventListener('click', (event) => {
    const link = event.target.closest('a[data-youtube]');

    if (!link || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) {
        return;
    }

    event.preventDefault();

    const player = document.createElement('iframe');
    player.src = `https://www.youtube-nocookie.com/embed/${encodeURIComponent(link.dataset.youtube)}?autoplay=1&rel=0`;
    player.title = 'Video';
    player.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
    player.allowFullscreen = true;
    player.className = 'absolute inset-0 size-full';
    link.replaceWith(player);
    player.focus();
});
