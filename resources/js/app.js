// Let Vite fingerprint the images Blade references through Vite::asset().
// Imported as URLs so the bundler keeps them; the module itself ships no image data.
import.meta.glob('../images/**', { eager: true, query: '?url', import: 'default' });
