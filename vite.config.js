import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'],
            refresh: true,
            fonts: [
                // Open Sans + Roboto Mono đều có bộ dấu tiếng Việt; font tải về lúc build nên demo offline vẫn chạy.
                bunny('Open Sans', {
                    weights: [400, 600, 700, 800],
                    subsets: ['latin', 'latin-ext', 'vietnamese'],
                }),
                bunny('Roboto Mono', {
                    weights: [500, 700],
                    subsets: ['latin', 'latin-ext', 'vietnamese'],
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
