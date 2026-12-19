import type { ToolkitEntryListItemData } from "@generated/types/toolkits";

/**
 * Whether the words stand in the name of the toolkit or in the commands it gives, in any case; no words fit every toolkit.
 */
export function toolkitHasWords(item: ToolkitEntryListItemData, words: string): boolean {
    return [item.label, ...item.commands].join(" ").toLowerCase().includes(words.trim().toLowerCase());
}
