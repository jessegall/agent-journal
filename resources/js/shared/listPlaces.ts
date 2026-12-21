/** Where a viewer left a list to open one of its items: how far it was scrolled, and the item. */
export type ListPlace = { scrollTop: number; itemKey: string };

/**
 * Where each list was left and which of its groups stand open, by the address of the list, kept across visits, so the
 * way back from an item leads to the same place.
 */
const places = new Map<string, ListPlace>();
const openGroups = new Map<string, boolean>();

/**
 * Keeps where the list was left.
 */
export function keepListPlace(address: string, place: ListPlace): void {
    places.set(address, place);
}

/**
 * Where the list was left, given once; nothing for a list no item was opened from since.
 */
export function takeListPlace(address: string): ListPlace | undefined {
    const place = places.get(address);

    places.delete(address);

    return place;
}

/**
 * Keeps whether the viewer opened or folded the group of the list.
 */
export function keepGroupOpen(address: string, group: string, isOpen: boolean): void {
    openGroups.set(`${address} ${group}`, isOpen);
}

/**
 * Whether the viewer opened or folded the group of the list; nothing for a group nobody pressed.
 */
export function keptGroupOpen(address: string, group: string): boolean | undefined {
    return openGroups.get(`${address} ${group}`);
}
