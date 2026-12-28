import type { PanelItemData, PanelListData } from "@/generated/types/core";
import { useListPages } from "@shared/useListPages";

/** The header in which a read of a panel's list says which version of each item the panel holds. */
export const HELD_VERSIONS_HEADER = "Journal-Panel-List-Held";

/** The header in which a read of a panel's list says how many items of each group it shows. */
export const SHOWN_COUNTS_HEADER = "Journal-Panel-List-Shown";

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
 * How many pages and items the list of a panel shows of each group, and which items it holds, so a read of the list
 * brings back as many and sends only what the panel lacks.
 */
export function usePanelListPages(held: () => PanelItemData[], list = "items"): { showOlder: (group: string) => void } {
    const { showMore } = useListPages(list, heldHeader);

    function heldHeader(): Record<string, string> {
        const versions = held()
            .slice(0, HELD_LIMIT)
            .flatMap(({ key, version }) => (version === null ? [] : [[key, version]]));

        return { ...headerOf(HELD_VERSIONS_HEADER, versions), ...shownHeader() };
    }

    function shownHeader(): Record<string, string> {
        const groups = Map.groupBy(held(), ({ group }) => group?.key);
        const counts = [...groups].flatMap(([key, items]) => (key === undefined ? [] : [[key, items.length]]));

        return headerOf(SHOWN_COUNTS_HEADER, counts);
    }

    function headerOf(name: string, pairs: (string | number)[][]): Record<string, string> {
        return pairs.length === 0 ? {} : { [name]: JSON.stringify(Object.fromEntries(pairs)) };
    }

    return { showOlder: showMore };
}
