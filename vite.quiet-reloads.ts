import { readFileSync } from 'node:fs';
import type { ModuleNode, Plugin, ViteDevServer } from 'vite';

/**
 * Holds the development server's hot updates until no watched file changed for the quiet period, then sends them at
 * once; drops them while hot reload is off, so the page takes new code only when it is loaded again. A PHP change never
 * reloads the page: the next request simply reaches the server.
 */
export function quietReloads(quietMilliseconds: number, hotReloadByDefault: boolean): Plugin {
    const heldModules = new Set<ModuleNode>();
    let timer: ReturnType<typeof setTimeout> | undefined;
    let server: ViteDevServer | undefined;

    function holdUntilQuiet(): void {
        clearTimeout(timer);
        timer = setTimeout(sendHeld, quietMilliseconds);
    }

    function sendHeld(): void {
        const modules = [...heldModules];
        heldModules.clear();
        modules.forEach((module) => void server?.reloadModule(module));
    }

    function isHotReload(): boolean {
        try {
            return readFileSync('storage/installation/requests/hot-reload', 'utf8').trim() === 'on';
        } catch {
            return hotReloadByDefault;
        }
    }

    return {
        name: 'journal-quiet-reloads',
        apply: 'serve',
        configureServer(devServer) {
            server = devServer;
        },
        handleHotUpdate({ modules }) {
            if (isHotReload()) {
                modules.forEach((module) => heldModules.add(module));
                holdUntilQuiet();
            }

            return [];
        },
    };
}
