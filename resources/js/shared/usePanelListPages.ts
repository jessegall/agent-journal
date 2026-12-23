import { http, router } from "@inertiajs/vue3";
import { onScopeDispose } from "vue";
import type { HttpRequestConfig } from "@inertiajs/core";
import type { PanelItemData, PanelListData } from "@/generated/types/core";
import { requestedNames } from "@shared/automaticRequests";

/** The header in which a read of a panel's list says how many pages of each group the panel shows. */
export const PAGE_COUNTS_HEADER = "Journal-Panel-List-Pages";

/** The header in which a read of a panel's list says which version of each item the panel holds. */
export const HELD_VERSIONS_HEADER = "Journal-Panel-List-Held";

/** The most items the header names, so it stays well below what a server takes; the others are sent again. */
const HELD_LIMIT = 100;

/**
 * The items the list shows, in its order. A read of the list brings only the items that are new or changed, which the page
 * merges with the ones it holds, so what it holds can be more than what it shows.
 */
export function shownItemsOf(list: PanelListData): PanelItemData[] {
    const held = new Map(list.items.map((item) => [item.key, item]));

    return list.keys.flatMap((key) => held.get(key) ?? []);
}

/**
 * How many pages the list of a panel shows of each group, and which items it holds. Every read of the list says so, a live
 * update too, so only what the panel lacks is sent, the older items stay up to date, and the address of the page stays the
 * same. The list is the prop with that name; one inside a card is read with the whole card too.
 */
export function usePanelListPages(held: () => PanelItemData[], list = "items"): { showOlder: (group: string) => void } {
    const pageCounts = new Map<string, number>();

    function showOlder(group: string): void {
        pageCounts.set(group, (pageCounts.get(group) ?? 1) + 1);
        router.reload({ only: [list], preserveErrors: true });
    }

    function withListState(config: HttpRequestConfig): HttpRequestConfig {
        if (!requestedNames(config).some((name) => list === name || list.startsWith(`${name}.`))) return config;

        return { ...config, headers: { ...config.headers, ...pagesHeader(), ...heldHeader() } };
    }

    function pagesHeader(): Record<string, string> {
        return pageCounts.size === 0 ? {} : { [PAGE_COUNTS_HEADER]: JSON.stringify(Object.fromEntries(pageCounts)) };
    }

    function heldHeader(): Record<string, string> {
        const versions = held()
            .slice(0, HELD_LIMIT)
            .flatMap(({ key, version }) => (version === null ? [] : [[key, version]]));

        return versions.length === 0 ? {} : { [HELD_VERSIONS_HEADER]: JSON.stringify(Object.fromEntries(versions)) };
    }

    onScopeDispose(http.onRequest(withListState));

    return { showOlder };
}
