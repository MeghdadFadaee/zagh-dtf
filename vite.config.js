import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [laravel({
        input: ['resources/css/studio.css', 'resources/js/navigation.ts', 'resources/js/preview.ts', 'resources/js/store.ts'],
        refresh: true,
    })],
});
