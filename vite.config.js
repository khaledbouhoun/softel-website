import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// Tailwind CSS v3 (same major as the former Play CDN) runs through PostCSS.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/portal.js'],
            refresh: true,
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
