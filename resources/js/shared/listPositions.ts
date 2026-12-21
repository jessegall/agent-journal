/** Where a viewer left a list to open one of its items: how far it was scrolled, and the item. */
export type ListPosition = { scrollTop: number; itemKey: string };

/**
 * Where each list was left, by the address of the list, kept across visits, so the way back from an item leads to the same
 * position.
 */
const positions = new Map<string, ListPosition>();

/**
 * Keeps where the list was left.
 */
export function keepListPosition(address: string, position: ListPosition): void {
    positions.set(address, position);
}

/**
 * Where the list was left, given once; nothing for a list no item was opened from since.
 */
export function takeListPosition(address: string): ListPosition | undefined {
    const position = positions.get(address);

    positions.delete(address);

    return position;
}
