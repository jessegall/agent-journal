import laravel from 'laravel-vite-plugin';
import { defineConfig } from 'vite-plus';
import { fonts } from './vite.fonts';

// Fetches the fonts into the plugin's cache, so the build of the screens needs no network (.docker/app/Dockerfile).
export default defineConfig({
    plugins: [laravel({ input: ['vite.fonts.ts'], refresh: false, fonts })],
});
