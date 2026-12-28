import { usePage } from "@inertiajs/vue3";
import { computed, shallowRef, watch, type ComputedRef } from "vue";
import type { PanelItemData, PanelListData } from "@generated/types/core";
import { reloadProps } from "@shared/partialReloads";
import { useViewerEvent } from "@shared/useViewerEvent";

const ROW_SHOWN = ".StartedAgentRowShown";

type RowShown = { inboxId: string; item: PanelItemData };

/** The keys with the one of the item first in the group of the item; null while no other of that group shows. */
function movedKeys(keys: string[], item: PanelItemData, groupOf: (key: string) => string | undefined): string[] | null {
    const others = keys.filter((key) => key !== item.key);
    const place = others.findIndex((key) => groupOf(key) === item.group?.key);

    return place < 0 ? null : [...others.slice(0, place), item.key, ...others.slice(place)];
}

/**
 * The list of the child agents of a chat, with each row that came in a broadcast since in its place, so a step of one
 * agent asks the server nothing. A row the list does not know, or the first of its group, makes the list read itself anew,
 * once for each: one on an older page stays unknown.
 */
export function useStartedAgentRows(list: () => PanelListData, listName: string): ComputedRef<PanelListData> {
    const page = usePage();
    const changed = shallowRef<PanelListData | null>(null);
    const current = computed(() => changed.value ?? list());
    const asked = new Set<string>();

    watch(list, () => (changed.value = null));

    useViewerEvent<RowShown>(ROW_SHOWN, ({ inboxId, item }) => {
        if (!page.url.includes(inboxId)) return;

        const { items, keys, olderCounts } = current.value;
        const known = items.find(({ key }) => key === item.key);
        const groups = new Map(items.map(({ key, group }) => [key, group?.key]));
        const isMoved = known?.group?.key !== item.group?.key;
        const newKeys = isMoved ? movedKeys(keys, item, (key) => groups.get(key)) : keys;

        if (known === undefined || newKeys === null) {
            const place = `${item.key} ${item.group?.key}`;

            if (!asked.has(place)) reloadProps({ only: [listName] });

            asked.add(place);

            return;
        }

        changed.value = {
            items: items.map((held) => (held.key === item.key ? item : held)),
            keys: newKeys,
            olderCounts,
        };
    });

    return current;
}
