import { http, router } from "@inertiajs/vue3";
import { onScopeDispose } from "vue";
import type { HttpRequestConfig } from "@inertiajs/core";
import { requestedNames } from "@shared/automaticRequests";

/** The header in which a read of a panel's list says how many pages of each group the panel shows. */
export const PAGE_COUNTS_HEADER = "Journal-Panel-List-Pages";

/**
 * How many pages the list of a panel shows of each group. Every read of the list says so, a live update too, so the
 * older items stay up to date, and the address of the page stays the same. The list is the prop with that name; one inside a
 * card is read with the whole card too.
 */
export function usePanelListPages(list = "items"): { showOlder: (group: string) => void } {
    const pageCounts = new Map<string, number>();

    function showOlder(group: string): void {
        pageCounts.set(group, (pageCounts.get(group) ?? 1) + 1);
        router.reload({ only: [list], preserveErrors: true });
    }

    function withPageCounts(config: HttpRequestConfig): HttpRequestConfig {
        if (
            pageCounts.size === 0 ||
            !requestedNames(config).some((name) => list === name || list.startsWith(`${name}.`))
        )
            return config;

        const counts = JSON.stringify(Object.fromEntries(pageCounts));

        return { ...config, headers: { ...config.headers, [PAGE_COUNTS_HEADER]: counts } };
    }

    onScopeDispose(http.onRequest(withPageCounts));

    return { showOlder };
}
