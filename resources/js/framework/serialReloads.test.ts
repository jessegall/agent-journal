// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from 'vitest';

type Options = { onStart?: (visit: unknown) => void; onFinish?: (visit: unknown) => void; only?: string[] };

const visits: Options[] = [];
const stopped = new Set<string>();

vi.mock('@inertiajs/vue3', () => ({
    router: {
        reload(options: Options) {
            (this as unknown as { doReload: (options: Options) => void }).doReload(options);
        },
        doReload(options: Options) {
            visits.push(options);

            if (!stopped.has(options.only?.[0] ?? '')) {
                options.onStart?.({});
            }
        },
    },
}));

const { router } = await import('@inertiajs/vue3');
const { serializeReloads } = await import('./serialReloads');
serializeReloads();

beforeEach(() => {
    visits.length = 0;
    stopped.clear();
});

describe('serial reloads', () => {
    it('sends a reload only once the one before it finished', async () => {
        router.reload({ only: ['window_tasks'] });
        router.reload({ only: ['load_shell_notifications'] });
        await vi.waitFor(() => expect(visits).toHaveLength(1));

        visits[0].onFinish?.({});
        await vi.waitFor(() => expect(visits).toHaveLength(2));
        expect(visits[1].only).toEqual(['load_shell_notifications']);
        visits[1].onFinish?.({});
    });

    it('goes on past a reload a before listener stopped', async () => {
        stopped.add('stopped');
        router.reload({ only: ['stopped'] });
        router.reload({ only: ['next'] });

        await vi.waitFor(() => expect(visits).toHaveLength(2));
        visits[1].onFinish?.({});
    });
});
