/**
 * Whether each page's panel was open on the page shown before, kept across visits, so a panel slides in only when it
 * opens where none was open.
 */
const openStates = new Map<string, boolean>();

/**
 * Whether the panel of this key was shown closed on the page before; false when no page showed it yet.
 */
export function wasPanelClosed(key: string): boolean {
    return openStates.get(key) === false;
}

/**
 * Notes whether the panel of this key is open now.
 */
export function notePanelOpen(key: string, isOpen: boolean): void {
    openStates.set(key, isOpen);
}
