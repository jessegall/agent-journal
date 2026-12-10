import { router } from "@inertiajs/vue3";

/**
 * Changes a list page's query (search words, page, the row chosen) and reads the page again with it, keeping the
 * page's own state and scroll; a value of null or '' leaves the query.
 */
export function useListQuery() {
    /** The page's address with the query changed, such as a row's own address beside the list. */
    function hrefFor(changes: Record<string, string | number | null>): string {
        const url = new URL(window.location.href);

        for (const [name, value] of Object.entries(changes)) {
            if (value === null || value === "") {
                url.searchParams.delete(name);
            } else {
                url.searchParams.set(name, String(value));
            }
        }

        return `${url.pathname}${url.search}`;
    }

    function visit(changes: Record<string, string | number | null>, only?: string[]): void {
        router.get(hrefFor(changes), {}, { preserveState: true, preserveScroll: true, replace: true, only });
    }

    return { hrefFor, visit };
}
