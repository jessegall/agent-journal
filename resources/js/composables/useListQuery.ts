import { router } from '@inertiajs/vue3';

/**
 * Changes a list page's query (search words, page, the row chosen) and reads the page again with it, keeping the
 * page's own state and scroll; a value of null or '' leaves the query.
 */
export function useListQuery() {
    function visit(changes: Record<string, string | number | null>): void {
        const url = new URL(window.location.href);

        for (const [name, value] of Object.entries(changes)) {
            if (value === null || value === '') {
                url.searchParams.delete(name);
            } else {
                url.searchParams.set(name, String(value));
            }
        }

        router.get(`${url.pathname}${url.search}`, {}, { preserveState: true, preserveScroll: true, replace: true });
    }

    return { visit };
}
