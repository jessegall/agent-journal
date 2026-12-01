import type { ReloadOptions } from '@inertiajs/core';
import { router } from '@inertiajs/vue3';


// Inertia's own reload and its deferred props both go through this internal method, so the queue sits on it.
type ReloadingRouter = { doReload: (options?: ReloadOptions) => void };

/**
 * Inertia keeps only the newest page commit: when two partial reloads answer together, the first answer is dropped and
 * the second was merged before the first landed, so a loader's prop vanishes. The queue runs reloads one at a time,
 * the first once Inertia committed the first page, which cancels any reload sent before it.
 */
class ReloadQueue {
    private last: Promise<void>;

    constructor(firstPageCommitted: Promise<void>) {
        this.last = firstPageCommitted;
    }

    /**
     * Runs the reload once the one before it finished; a reload a before listener stopped never starts, so the next
     * one goes on.
     */
    add(reload: (options: ReloadOptions) => void, options: ReloadOptions): void {
        this.last = this.last.then(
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

                    if (!hasStarted) {
                        done();
                    }
                }),
        );
    }
}

/**
 * Makes every partial reload of the app, the page's deferred props included, wait for the reload before it to
 * finish, so each answer merges into the page as the previous one left it.
 */
export function serializeReloads(): void {
    const queue = new ReloadQueue(
        new Promise((committed) => {
            const stop = router.on('navigate', () => {
                stop();
                committed();
            });
        }),
    );
    const reloading = router as unknown as ReloadingRouter;
    const reload = reloading.doReload.bind(router);

    reloading.doReload = (options: ReloadOptions = {}): void => queue.add(reload, options);
}
