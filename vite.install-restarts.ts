import { readFileSync } from 'node:fs';
import { resolve } from 'node:path';
import type { Plugin } from 'vite';

/** The file an update writes the installed commit to. */
const INSTALLED_COMMIT = '.installed-commit';

/** The file the Developer settings write hot reload to. */
const HOT_RELOAD = 'storage/installation/requests/hot-reload';

/**
 * Whether hot reload is on: as the Developer settings last wrote it, else as JOURNAL_HOT_RELOAD in .env says.
 */
export function isHotReloadOn(hotReloadByDefault: boolean): boolean {
    try {
        return readFileSync(HOT_RELOAD, 'utf8').trim() === 'on';
    } catch {
        return hotReloadByDefault;
    }
}

/**
 * What the development server watches while hot reload is off: only the installed commit and the hot reload switch, and
 * the folders that lead to them, so polling looks at a handful of paths instead of every file of the project.
 */
export function watchesOnlyInstalls(root: string): (path: string) => boolean {
    const watched = [INSTALLED_COMMIT, HOT_RELOAD].map((file) => resolve(root, file));

    return (path: string) => {
        const full = resolve(root, path);

        return !watched.some((file) => file === full || file.startsWith(`${full}/`));
    };
}

/**
 * Ends the development server once an update installed a new commit or hot reload was switched, and .docker/dev/vite.sh
 * starts it anew, so the page gets the new code at its next load without the server watching every file meanwhile. A
 * restart inside the same process keeps the types the Vue compiler read before, and a page with new ones fails.
 */
export function installRestarts(): Plugin {
    return {
        name: 'journal-install-restarts',
        apply: 'serve',
        configureServer(server) {
            const files = [INSTALLED_COMMIT, HOT_RELOAD].map((file) => resolve(server.config.root, file));

            server.watcher.add(files);
            server.watcher.on('all', (_event, path) => {
                if (files.includes(resolve(server.config.root, path))) {
                    void server.close().finally(() => process.exit(0));
                }
            });
        },
    };
}
