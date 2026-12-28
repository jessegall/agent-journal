import { http, usePage } from "@inertiajs/vue3";
import { computed, onScopeDispose, shallowRef, watch, type ComputedRef } from "vue";
import type { PanelItemData, PanelListData } from "@generated/types/core";
import { requestedNames } from "@shared/automaticRequests";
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

/** The list with the row in the place of how it looked before, or first in its group when it is new there. */
function withRow(list: PanelListData, item: PanelItemData, newestRead: string): PanelListData {
    const { items, keys, olderCounts } = list;
    const known = items.find(({ key }) => key === item.key);
    const groups = new Map(items.map(({ key, group }) => [key, group]));
    const isMoved = known?.group?.key !== item.group?.key;

    return {
        items: known ? items.map((held) => (held.key === item.key ? item : held)) : [...items, item],
        keys: isMoved ? movedKeys(keys, item, (key) => groups.get(key) ?? null) : keys,
        olderCounts: known || item.key > newestRead ? olderCounts : withoutOne(olderCounts, item.group),
    };
}

/** The numbers without a row the list left out until now, which stood among the older ones of its group. */
function withoutOne(olderCounts: Record<string, number>, group: Group): Record<string, number> {
    const count = group === null ? 0 : (olderCounts[group.key] ?? 0);

    return group === null || count === 0 ? olderCounts : { ...olderCounts, [group.key]: count - 1 };
}

/**
 * The list of the child agents of a chat, with each row that came in a broadcast since in its place, also one that came
 * while the list was being read. A row of an agent that is done and that the list lacks makes the list read itself anew,
 * once for each.
 */
export function useStartedAgentRows(list: () => PanelListData, listName: string): ComputedRef<PanelListData> {
    const page = usePage();
    const changed = shallowRef<PanelListData | null>(null);
    const current = computed(() => changed.value ?? list());
    const asked = new Set<string>();
    const newer = new Map<string, PanelItemData>();

    watch(list, (read) => {
        changed.value = newer.size === 0 ? null : [...newer.values()].reduce(addRow, read);
    });

    onScopeDispose(
        http.onRequest((config) => {
            if (readsList(requestedNames(config))) newer.clear();

            return config;
        }),
    );

    useViewerEvent<RowShown>(ROW_SHOWN, ({ inboxId, item }) => {
        if (!page.url.includes(inboxId)) return;

        const isKnown = current.value.items.some(({ key }) => key === item.key);

        if (!isKnown && item.hasEnded) {
            if (!asked.has(item.key)) reloadProps({ only: [listName] });

            asked.add(item.key);

            return;
        }

        newer.set(item.key, item);
        changed.value = addRow(current.value, item);
    });

    function addRow(shown: PanelListData, item: PanelItemData): PanelListData {
        return withRow(shown, item, list().keys.toSorted().at(-1) ?? "");
    }

    // A visit names no values, as it reads them all.
    function readsList(names: string[]): boolean {
        return names.length === 0 || names.some((name) => listName === name || listName.startsWith(`${name}.`));
    }

    return current;
}
