import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Certification app: Breeze auth pages (guest layout).
                'resources/css/app.css',
                'resources/js/app.js',
                // Internal audit module (/audit-internal).
                'resources/css/audit.css',
                'resources/js/audit.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
