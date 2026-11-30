import type { ReloadOptions } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';

// Inertia keeps only the newest page commit: when two partial reloads answer together, the first answer is dropped and
// the second was merged before the first landed, so a window's or loader's prop vanishes. Reloads run one at a time,
// and the first waits until Inertia committed the first page, which cancels any reload sent before it.
let last: Promise<void> = Promise.resolve();

// Inertia's own reload and its deferred props both go through this internal method, so the queue sits on it.
type ReloadingRouter = { doReload: (options?: ReloadOptions) => void };

/**
 * Makes every partial reload of the app, the page's deferred props included, wait for the reload before it to
 * finish, so each answer merges into the page as the previous one left it.
 */
export function serializeReloads(): void {
    last = new Promise((committed) => {
        const stop = router.on('navigate', () => {
            stop();
            committed();
        });
    });
    const reloading = router as unknown as ReloadingRouter;
    const reload = reloading.doReload.bind(router);

    reloading.doReload = (options: ReloadOptions = {}): void => {
        last = last.then(
            () =>
                new Promise<void>((done) => {
                    let hasStarted = false;
                    reload({
                        ...options,
                        onStart: (visit) => {
                            hasStarted = true;
                            options.onStart?.(visit);
                        },
                        onFinish: (visit) => {
                            options.onFinish?.(visit);
                            done();
                        },
                    });

                    // A visit a before listener stopped never starts and never finishes, so the next one goes on.
                    if (!hasStarted) {
                        done();
                    }
                }),
        );
    };
}
