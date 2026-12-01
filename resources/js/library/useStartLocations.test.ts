import { beforeEach, describe, expect, it, vi } from 'vitest';

type Reload = {
    only: string[];
    data: Record<string, unknown>;
    onSuccess: (visit: { props: Record<string, unknown> }) => void;
    onFinish: () => void;
};

const reloads: Reload[] = [];

vi.mock('@inertiajs/vue3', () => ({
    router: { reload: (options: Reload) => reloads.push(options) },
}));

const { useStartLocations } = await import('./useStartLocations');

function location(label: string) {
    return { sourceType: 'binding', sourceId: label, label, environment: 'Main', machine: 'Owner laptop' };
}

function answer(reload: Reload, labels: string[], nextCursor: string | null): void {
    reload.onSuccess({
        props: {
            startLocations: {
                locations: labels.map(location),
                nextCursor,
                scratchFolderDescription: 'The agent keeps its own folder.',
            },
        },
    });
    reload.onFinish();
}

describe('the start locations', () => {
    beforeEach(() => {
        reloads.length = 0;
    });

    it('reloads only the start locations, with the search and no cursor for a first page', () => {
        const locations = useStartLocations();

        locations.find('  shop ');

        expect(reloads[0].only).toEqual(['startLocations']);
        expect(reloads[0].data).toEqual({ locationQuery: 'shop', locationCursor: '', locationEveryProject: false });
    });

    it('adds the next page to the rows shown and stops when there is no next page', () => {
        const locations = useStartLocations();
        locations.find('');
        answer(reloads[0], ['Journal', 'Project 1'], 'cursor-1');

        locations.showMore();
        expect(reloads[1].data).toEqual({ locationQuery: '', locationCursor: 'cursor-1', locationEveryProject: false });
        answer(reloads[1], ['Project 7'], null);
        locations.showMore();

        expect(locations.locations.value.map((row) => row.label)).toEqual(['Journal', 'Project 1', 'Project 7']);
        expect(reloads).toHaveLength(2);
    });

    it('drops the answer to a search that a newer one replaced', () => {
        const locations = useStartLocations();
        locations.find('sh');
        locations.find('shop');

        answer(reloads[0], ['Stale'], null);
        answer(reloads[1], ['Shop'], null);

        expect(locations.locations.value.map((row) => row.label)).toEqual(['Shop']);
        expect(locations.isLoading.value).toBe(false);
    });
});
