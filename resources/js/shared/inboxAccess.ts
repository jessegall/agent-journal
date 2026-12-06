/**
 * The signal that this browser lost access to an inbox. Listeners clear the data they retained for that inbox.
 */
type InboxAccessListener = (inboxId: string) => void;

const listeners = new Set<InboxAccessListener>();

export function onInboxAccessEnded(listener: InboxAccessListener): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
}

export function notifyInboxAccessEnded(inboxId: string): void {
    listeners.forEach((listener) => listener(inboxId));
}
