import { usePage } from "@inertiajs/vue3";
import { computed, shallowRef, watch, type ComputedRef } from "vue";
import type { PanelItemData, PanelListData } from "@generated/types/core";
import { reloadProps } from "@shared/partialReloads";
import { useViewerEvent } from "@shared/useViewerEvent";

const ROW_SHOWN = ".StartedAgentRowShown";

type RowShown = { inboxId: string; item: PanelItemData };

type Group = PanelItemData["group"];

/** The keys with the one of the item first in its group, which stands where its position puts it when it was empty. */
function movedKeys(keys: string[], item: PanelItemData, groupOf: (key: string) => Group): string[] {
    const others = keys.filter((key) => key !== item.key);
    const own = others.findIndex((key) => groupOf(key)?.key === item.group?.key);
    const next = others.findIndex((key) => (groupOf(key)?.position ?? 0) > (item.group?.position ?? 0));
    const place = [own, next, others.length].find((found) => found >= 0);

    return [...others.slice(0, place), item.key, ...others.slice(place)];
}

/**
 * The list of the child agents of a chat, with each row that came in a broadcast since in its place, so a new agent and a
 * step of one ask the server nothing. A row of an agent that is done and that the list does not know makes the list read
 * itself anew, once for each: one on an older page stays unknown.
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

        if (known === undefined && item.hasEnded) {
            if (!asked.has(item.key)) reloadProps({ only: [listName] });

            asked.add(item.key);

            return;
        }

        const groups = new Map(items.map(({ key, group }) => [key, group]));
        const isMoved = known?.group?.key !== item.group?.key;

        changed.value = {
            items: known ? items.map((held) => (held.key === item.key ? item : held)) : [...items, item],
            keys: isMoved ? movedKeys(keys, item, (key) => groups.get(key) ?? null) : keys,
            olderCounts,
        };
    });

    return current;
}
