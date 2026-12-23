import type { PanelItemData } from "@/generated/types/core";

/** Whether an item is over, as it stands in a group that starts folded. */
export function hasEnded(item: PanelItemData): boolean {
    return item.group?.isFolded === true;
}
