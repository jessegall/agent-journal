import type { PanelItemData, PanelListData } from "@/generated/types/core";
import { useListPages } from "@shared/useListPages";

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
 * How many pages the list of a panel shows of each group, and which items it holds, so a read of the list sends only what
 * the panel lacks.
 */
export function usePanelListPages(held: () => PanelItemData[], list = "items"): { showOlder: (group: string) => void } {
    const { showMore } = useListPages(list, heldHeader);

    function heldHeader(): Record<string, string> {
        const versions = held()
            .slice(0, HELD_LIMIT)
            .flatMap(({ key, version }) => (version === null ? [] : [[key, version]]));

        return versions.length === 0 ? {} : { [HELD_VERSIONS_HEADER]: JSON.stringify(Object.fromEntries(versions)) };
    }

    return { showOlder: showMore };
}
