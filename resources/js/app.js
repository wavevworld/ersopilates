// Let Vite fingerprint the images Blade references through Vite::asset().
// Imported as URLs so the bundler keeps them; the module itself ships no image data.
import.meta.glob('../images/**', { eager: true, query: '?url', import: 'default' });

// A video posted with a photo plays only when asked. One button toggles play and pause,
// so it can always be stopped, by keyboard too.
document.querySelectorAll('video[data-on-demand]').forEach((video) => {
    const button = video.parentElement.querySelector('button[data-play]');

    if (!button) {
        return;
    }

    const showState = () => {
        button.querySelector('[data-icon="play"]').hidden = !video.paused;
        button.querySelector('[data-icon="pause"]').hidden = video.paused;
        button.setAttribute('aria-label', video.paused ? 'Play the video' : 'Pause the video');
    };

    video.addEventListener('play', showState);
    video.addEventListener('pause', showState);
    // A source that fails to load (404, unsupported codec) never rejects play(): the error
    // fires on the <source>. Pausing puts the play icon back over the photo.
    video.querySelectorAll('source').forEach((source) => source.addEventListener('error', () => video.pause()));
    button.addEventListener('click', () => (video.paused ? video.play().catch(() => video.pause()) : video.pause()));
    button.hidden = false;
});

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
