import { beforeEach, describe, expect, it, vi } from 'vitest';
import { HttpCancelledError, interceptors } from '@inertiajs/core';
import type { HttpResponse, InternalActiveVisit } from '@inertiajs/core';
import { reactive } from 'vue';

const listeners = new Map<string, Array<(event: CustomEvent) => void>>();
const page = reactive({ url: '/home', props: { viewer: { type: 'owner', id: 'user-1', canShare: true } as { type: string; id?: string; canShare: boolean } } });

vi.mock('@inertiajs/vue3', () => ({
    usePage: () => page,
    router: {
        on: (name: string, listener: (event: CustomEvent) => void) => {
            listeners.set(name, [...(listeners.get(name) ?? []), listener]);

            return () => undefined;
        },
    },
}));

const { clearProtectedViews, isRevealed, onPurge, pageAddressOf, protectVisitResponses, purge, trackProtectedRead } =
    await import('./protectedView');

let visitCount = 0;

/** An active Inertia visit holding only the fields the response guard reads; it sends no header unless given. */
function activeVisit(
    fields: Pick<InternalActiveVisit, 'id' | 'only' | 'onBeforeUpdate'> & Partial<Pick<InternalActiveVisit, 'headers'>>,
): InternalActiveVisit {
    return { headers: {}, ...fields } as unknown as InternalActiveVisit;
}

function fire(name: string, visit: object): void {
    listeners.get(name)?.forEach((listener) => listener(new CustomEvent(name, { detail: { visit } })));
}

/**
 * Runs one visit that asked for these props and ended as given.
 */
function visit(only: string[], ending: { completed: boolean; cancelled?: boolean } = { completed: true }): void {
    const id = `visit-${++visitCount}`;
    fire('before', { id, only });
    fire('start', { id, only });
    fire('finish', { id, only, completed: ending.completed, cancelled: ending.cancelled ?? false, interrupted: false });
}

describe('protected views', () => {
    beforeEach(() => {
        purge();
        page.url = '/home';
        page.props.viewer = { type: 'owner', id: 'user-1', canShare: true };
    });

    it('cancels a protected read still in flight when a newer visit starts, so its late answer is never installed', () => {
        const older = { cancel: vi.fn() };
        trackProtectedRead(older);

        fire('before', { id: 'newer', only: ['page'] });

        expect(older.cancel).toHaveBeenCalledOnce();
    });

    it('reveals only the props a successful visit asked for, so a counts-only reload leaves a dialog hidden', () => {
        visit(['navigationCounts']);

        expect(isRevealed('navigationCounts')).toBe(true);
        expect(isRevealed('inspector')).toBe(false);
    });

    it('hides protected props after a reconnect until a read that includes them succeeds', () => {
        visit(['page', 'inspector']);
        clearProtectedViews();

        expect(isRevealed('page')).toBe(false);
        visit(['navigationCounts']);
        expect(isRevealed('page')).toBe(false);
        visit(['page'], { completed: false, cancelled: true });
        expect(isRevealed('page')).toBe(false);
        visit(['page']);
        expect(isRevealed('page')).toBe(true);
        expect(isRevealed('inspector')).toBe(false);
    });

    it('reveals nothing for another user', () => {
        visit(['page']);

        page.props.viewer = { type: 'owner', id: 'user-2', canShare: true };

        expect(isRevealed('page')).toBe(false);
    });

    it('clears what was revealed on a denial and calls every purger', () => {
        const purger = vi.fn();
        const stop = onPurge(purger);
        visit([]);
        expect(isRevealed('page')).toBe(true);

        purge();

        expect(isRevealed('page')).toBe(false);
        expect(purger).toHaveBeenCalledOnce();
        stop();
    });

    it('rejects an old response before Inertia merges it after returning to the same selection', async () => {
        let selection = 'a';
        protectVisitResponses(() => selection);
        const old = activeVisit({ id: 'a-first', only: ['review_requests'], onBeforeUpdate: () => {} });
        const response = {} as HttpResponse;
        fire('start', old);

        selection = 'b';
        visit(['review_requests']);
        selection = 'a';
        visit(['review_requests']);

        await expect(interceptors.processResponse(old, response)).rejects.toBeInstanceOf(HttpCancelledError);
    });

    it('keeps a loader call\'s answer when a later loader call asks for the same failure prop', async () => {
        protectVisitResponses(() => 'a');
        const only = ['load_shell_search', 'loaderFailure'];
        const search = activeVisit({
            id: 'search-call',
            only,
            onBeforeUpdate: () => {},
            headers: { 'X-Journal-Loader': 'shell.search' },
        });
        const response = {} as HttpResponse;
        fire('start', search);

        visit(['load_shell_search_sources', 'loaderFailure']);

        await expect(interceptors.processResponse(search, response)).resolves.toBe(response);
    });
});

describe('the page a protected view belongs to', () => {
    it('leaves out the parts Home windows keep for themselves and keeps the rest', () => {
        expect(pageAddressOf('/?window[connections.file][path]=a.go&q=x&window[chat.conversation][chat]=1')).toBe('/?q=x');
        expect(pageAddressOf('/tasks/12')).toBe('/tasks/12');
    });
});
