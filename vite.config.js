import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
            fonts: [
                bunny('Jost', {
                    weights: [300, 400, 500],
                    preload: [{ weight: 300 }],
                    fallbacks: ['Century Gothic', 'Futura', 'sans-serif'],
                }),
                bunny('Figtree', {
                    weights: [400, 500, 600],
                    preload: [{ weight: 400 }],
                    fallbacks: ['Segoe UI', 'system-ui', 'sans-serif'],
                }),
            ],
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
