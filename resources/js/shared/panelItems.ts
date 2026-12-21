import type { PanelItemData } from "@/generated/types/core";

/** Whether the item stands large in its list, as one with a second line does. */
export function isLargeItem(item: PanelItemData): boolean {
    return item.line !== null;
}
