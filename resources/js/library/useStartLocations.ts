import { router } from '@inertiajs/vue3';
import { ref, shallowRef } from 'vue';
import type { ProjectLocationData, ProjectLocationPageData } from '@generated/types/core';

/**
 * The places a new agent may start in, read a page at a time by a partial reload of startLocations alone, so only
 * the project field reloads: a new search starts at the first page, the next page joins the rows already shown, and
 * an answer to an older search is dropped.
 */
export function useStartLocations({ everyProject = false } = {}) {
    const locations = shallowRef<ProjectLocationData[]>([]);
    const nextCursor = ref<string | null>(null);
    const isLoading = ref(false);
    const search = ref('');
    const scratchFolderDescription = ref('');
    let latest = 0;

    function read(cursor: string | null): void {
        const asked = ++latest;
        const query = search.value;
        isLoading.value = true;

        router.reload({
            only: ['startLocations'],
            async: true,
            preserveUrl: true,
            preserveErrors: true,
            data: {
                locationQuery: query,
                locationCursor: cursor ?? '',
                ...(everyProject ? { locationEveryProject: '1' } : {}),
            },
            onSuccess: (visit) => {
                const page = visit.props.startLocations as ProjectLocationPageData | undefined;

                if (asked !== latest || page === undefined) {
                    return;
                }

                locations.value = cursor === null ? page.locations : [...locations.value, ...page.locations];
                nextCursor.value = page.nextCursor;
                scratchFolderDescription.value = page.scratchFolderDescription;
            },
            onFinish: () => {
                if (asked === latest) {
                    isLoading.value = false;
                }
            },
        });
    }

    return {
        locations,
        nextCursor,
        isLoading,
        scratchFolderDescription,
        search,
        /** Reads the first page of the search. */
        find(words: string): void {
            search.value = words.trim();
            read(null);
        },
        /** Reads the page after the rows shown, when there is one. */
        showMore(): void {
            if (nextCursor.value !== null) {
                read(nextCursor.value);
            }
        },
    };
}
