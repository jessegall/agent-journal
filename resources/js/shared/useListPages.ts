import { http, router } from "@inertiajs/vue3";
import type { HttpRequestConfig } from "@inertiajs/core";
import { onScopeDispose } from "vue";
import { requestedNames } from "@shared/automaticRequests";

/** The header in which a read of a list says how many pages of each group it shows. */
export const PAGE_COUNTS_HEADER = "Journal-Panel-List-Pages";

/**
 * How many pages a list shows of each of its groups. Every read of the list says so, a live update too, so what a user
 * asked for stays shown and the address of the page stays the same. The list is the prop with that name; one inside a card
 * is read with the whole card too.
 */
export function useListPages(
    list: string,
    headersBeside: () => Record<string, string> = () => ({}),
): { showMore: (...groups: string[]) => void } {
    const pageCounts = new Map<string, number>();

    function showMore(...groups: string[]): void {
        for (const group of groups) pageCounts.set(group, (pageCounts.get(group) ?? 1) + 1);

        router.reload({ only: [list], preserveErrors: true });
    }

    function withListState(config: HttpRequestConfig): HttpRequestConfig {
        if (!requestedNames(config).some((name) => list === name || list.startsWith(`${name}.`))) return config;

        return { ...config, headers: { ...config.headers, ...pagesHeader(), ...headersBeside() } };
    }

    function pagesHeader(): Record<string, string> {
        return pageCounts.size === 0 ? {} : { [PAGE_COUNTS_HEADER]: JSON.stringify(Object.fromEntries(pageCounts)) };
    }

    onScopeDispose(http.onRequest(withListState));

    return { showMore };
}
