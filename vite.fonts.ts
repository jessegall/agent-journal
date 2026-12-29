import { bunny } from 'laravel-vite-plugin/fonts';

// The fonts of the screens, which the frontend build and the step that fetches them for an image share.
export const fonts = [
    bunny('Geist', {
        weights: [400, 500, 600],
    }),
    bunny('Geist Mono', {
        weights: [400, 500],
    }),
];
