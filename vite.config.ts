import inertia from '@inertiajs/vite';
import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { fileURLToPath } from 'node:url';
import { defineConfig, lazyPlugins, loadEnv } from 'vite-plus';
import { installRestarts, isHotReloadOn, watchesOnlyInstalls } from './vite.install-restarts';
import { quietReloads } from './vite.quiet-reloads';
import { replacedFiles } from './vite.replaced-files';
import { fonts } from './vite.fonts';

// The Developer settings switch hot reload while the journal runs; JOURNAL_HOT_RELOAD in .env is its default.
const hotReloadByDefault = loadEnv('development', process.cwd(), 'JOURNAL_').JOURNAL_HOT_RELOAD === 'yes';

// With hot reload off the server watches only for an install, so it does not poll every file of the project.
const isWatchingFiles = isHotReloadOn(hotReloadByDefault);
const extensionTestFiles = process.env.JOURNAL_EXTENSION_TEST_FILES;

export default defineConfig({
    plugins: lazyPlugins(() => [
        // Hot updates wait until nothing changed for ten seconds, so a burst of edits updates once, and only while hot
        // reload is on.
        quietReloads(10_000, hotReloadByDefault),
        installRestarts(),
        replacedFiles(fileURLToPath(new URL('.', import.meta.url))),
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.ts'],
            // A PHP change never reloads the page: Octane reloads its workers and the next request gets the new code.
            refresh: false,
            fonts,
        }),
        inertia(),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        // An image build generates the routes with PHP first and builds in Node alone (.docker/app/Dockerfile).
        ...(process.env.WAYFINDER_GENERATED === '1'
            ? []
            : [wayfinder({ formVariants: false, command: 'JOURNAL_WITHOUT_DATABASE=yes php -d memory_limit=512M artisan wayfinder:generate' })]),
    ]),
    resolve: {
        // The shared kit and the generated types and routes, the same as tsconfig.paths.json names them.
        alias: {
            '@components': fileURLToPath(new URL('resources/js/components', import.meta.url)),
            '@layouts': fileURLToPath(new URL('resources/js/layouts', import.meta.url)),
            '@shared': fileURLToPath(new URL('resources/js/shared', import.meta.url)),
            '@domain/agents': fileURLToPath(new URL('domain/Core/Agents/resources/js', import.meta.url)),
            '@domain/toolkits': fileURLToPath(new URL('domain/Toolkits/resources/js', import.meta.url)),
            '@domain/documents': fileURLToPath(new URL('domain/Documents/resources/js', import.meta.url)),
            '@domain/comments': fileURLToPath(new URL('domain/Comments/resources/js', import.meta.url)),
            '@domain/chat': fileURLToPath(new URL('domain/Chat/resources/js', import.meta.url)),
            '@domain/questions': fileURLToPath(new URL('domain/Questions/resources/js', import.meta.url)),
            '@domain/automation': fileURLToPath(new URL('domain/Automation/resources/js', import.meta.url)),
            '@domain/profiles': fileURLToPath(new URL('domain/Profiles/resources/js', import.meta.url)),
            '@generated/texts': fileURLToPath(new URL('resources/js/generated/texts.ts', import.meta.url)),
            '@generated/types': fileURLToPath(new URL('resources/js/generated/types', import.meta.url)),
            '@generated/routes': fileURLToPath(new URL('resources/js/routes', import.meta.url)),
        },
        // One copy of CodeMirror's state and view: two copies break its instanceof checks.
        dedupe: ['@codemirror/state', '@codemirror/view'],
    },
    optimizeDeps: {
        // The dev server bundles the editor's packages together, so they share one copy of its state.
        include: [
            'codemirror',
            '@codemirror/autocomplete',
            '@codemirror/commands',
            '@codemirror/language',
            '@codemirror/lint',
            '@codemirror/state',
            '@codemirror/view',
        ],
    },
    server: {
        // The app container reaches the Vite container by this name for server-side rendering.
        allowedHosts: ['vite'],
        watch: {
            // In the Docker container on macOS the mounted folder sends no file events, so poll there.
            usePolling: process.env.LARAVEL_SAIL === '1',
            // Each poll walks every watched file, so it runs every two seconds rather than several times a second.
            interval: 2000,
            binaryInterval: 5000,
            // A change counts once the file has been still for five seconds, so a burst of generated files reloads once.
            awaitWriteFinish: { stabilityThreshold: 5000, pollInterval: 1000 },
            ignored: isWatchingFiles
                ? [
                // Polling walks every watched file each interval, so folders of run outputs, logs and history are left out.
                '**/.journal/**',
                '**/.git/**',
                '**/storage/**',
                '**/node_modules/**',
                '**/.agents/**',
                '**/.claude/**',
                '**/.cursor/**',
                '**/.junie/**',
                '**/vendor/**',
            ]
                : watchesOnlyInstalls(process.cwd()),
        },
    },
    lint: {
        ignorePatterns: [
            'vendor/**',
            'node_modules/**',
            'public/**',
            'bootstrap/ssr/**',
            'tailwind.config.js',
            'resources/js/actions/**',
            'resources/js/generated/**',
            'resources/js/components/ui/*',
            'resources/js/routes/**',
            'resources/js/wayfinder/**',
            'resources/js/types/generated/**',
        ],
        options: {
            denyWarnings: true,
            typeAware: true,
        },
    },
    fmt: {
        printWidth: 80,
        tabWidth: 4,
        singleQuote: true,
        semi: true,
        singleAttributePerLine: false,
        htmlWhitespaceSensitivity: 'css',
        ignorePatterns: [
            '.github/**',
            'composer.json',
            'resources/js/components/ui/*',
            'resources/views/mail/*',
            'resources/js/types/generated/**',
            'resources/js/routes/**',
            'resources/js/actions/**',
            'resources/js/generated/**',
            'resources/js/wayfinder/**',
            'docs/**',
            'tests/Fixtures/**',
            '.commandments/**',
        ],
        sortTailwindcss: {
            functions: ['clsx', 'cn', 'cva'],
            stylesheet: 'resources/css/app.css',
        },
    },
    test: {
        // One file at a time: a worker for every core would hold up all other work on the machine.
        maxWorkers: 1,
        fileParallelism: false,
        include: extensionTestFiles
            ? (JSON.parse(extensionTestFiles) as string[])
            : [
                'resources/js/**/*.test.ts',
                'domain/*/resources/js/**/*.test.ts',
                'domain/Core/*/resources/js/**/*.test.ts',
                'tools/refactoring/**/*.test.ts',
            ],
    },
});
