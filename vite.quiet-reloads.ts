import type { ModuleNode, Plugin, ViteDevServer } from 'vite';

/**
 * Holds the development server's reloads until no watched file changed for the quiet period, then sends them at once:
 * the hot updates of changed modules, and one full page reload when a PHP file changed.
 */
export function quietReloads(quietMilliseconds: number): Plugin {
    const heldModules = new Set<ModuleNode>();
    let isPageReloadHeld = false;
    let timer: ReturnType<typeof setTimeout> | undefined;
    let server: ViteDevServer | undefined;

    function holdUntilQuiet(): void {
        clearTimeout(timer);
        timer = setTimeout(sendHeld, quietMilliseconds);
    }

    function sendHeld(): void {
        const modules = [...heldModules];
        heldModules.clear();

        if (isPageReloadHeld) {
            isPageReloadHeld = false;
            server?.ws.send({ type: 'full-reload' });

            return;
        }

        modules.forEach((module) => void server?.reloadModule(module));
    }

    function holdPageReloadFor(file: string): void {
        if (file.endsWith('.php')) {
            isPageReloadHeld = true;
            holdUntilQuiet();
        }
    }

    return {
        name: 'journal-quiet-reloads',
        apply: 'serve',
        configureServer(devServer) {
            server = devServer;
            devServer.watcher.on('change', holdPageReloadFor);
        },
        handleHotUpdate({ modules }) {
            modules.forEach((module) => heldModules.add(module));
            holdUntilQuiet();

            return [];
        },
    };
}
