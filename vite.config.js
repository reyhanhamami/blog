import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';
import { readdirSync } from 'node:fs';

// Every template stylesheet is built, so switching templates never needs a new build.
const templateStyles = readdirSync('resources/css/templates').filter(file => file.endsWith('.css')).map(file => `resources/css/templates/${file}`);

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/admin.css', 'resources/js/admin.js', 'resources/css/public.css', 'resources/js/public.js', 'resources/js/public-home.js', ...templateStyles],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
