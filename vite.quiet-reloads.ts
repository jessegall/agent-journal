import type { ModuleNode, Plugin, ViteDevServer } from 'vite';

/**
 * Holds the development server's hot updates until no watched file changed for the quiet period, then sends them at
 * once. A PHP change never reloads the page: the next request simply reaches the reloaded server.
 */
export function quietReloads(quietMilliseconds: number): Plugin {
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

    return {
        name: 'journal-quiet-reloads',
        apply: 'serve',
        configureServer(devServer) {
            server = devServer;
        },
        handleHotUpdate({ modules }) {
            modules.forEach((module) => heldModules.add(module));
            holdUntilQuiet();

            return [];
        },
    };
}
