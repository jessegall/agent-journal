import { onUnmounted, shallowRef, watch, type ShallowRef } from "vue";
import type { PanelItemData } from "@/generated/types/core";
import { prefersReducedMotion } from "@shared/reducedMotion";

/** How long an item rests in its old group after its status changed, so the viewer sees the change before it moves. */
const REST = 900;

/**
 * The items of a list as they show: an item whose group changed shows its new status at once and moves after a moment.
 */
export function useSettledItems(items: () => PanelItemData[]): ShallowRef<PanelItemData[]> {
    const shown = shallowRef(items());
    let timer: number | undefined;

    function settle(): void {
        window.clearTimeout(timer);
        timer = undefined;
        shown.value = items();
    }

    watch(items, (changed) => {
        const isMoving = changed.some((item) => hasOtherGroup(item, shown.value));

        if (!isMoving || prefersReducedMotion()) return settle();

        shown.value = heldInPlace(shown.value, changed);
        timer ??= window.setTimeout(settle, REST);
    });

    onUnmounted(() => window.clearTimeout(timer));

    return shown;
}

function hasOtherGroup(item: PanelItemData, shown: PanelItemData[]): boolean {
    const before = shown.find((candidate) => candidate.key === item.key);

    return before !== undefined && before.group?.key !== item.group?.key;
}

/** The items shown before, in their place and their old group, with the new ones joined where they now stand. */
function heldInPlace(shown: PanelItemData[], changed: PanelItemData[]): PanelItemData[] {
    const held = shown.flatMap((before) => {
        const now = changed.find((candidate) => candidate.key === before.key);

        return now === undefined ? [] : [{ ...now, group: before.group }];
    });

    return changed.reduce((list, item, index) => {
        if (shown.some((before) => before.key === item.key)) return list;

        const previous = changed
            .slice(0, index)
            .reverse()
            .find((candidate) => list.some((listed) => listed.key === candidate.key));
        const at = previous === undefined ? 0 : list.findIndex((listed) => listed.key === previous.key) + 1;

        return [...list.slice(0, at), item, ...list.slice(at)];
    }, held);
}
