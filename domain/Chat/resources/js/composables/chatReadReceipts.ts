const pending = new Map<string, Set<string>>();

export function visibleChatReads(viewer: string, inboxId: string, messageIds: readonly string[]) {
    const key = viewer + "/" + inboxId;
    const held = pending.get(key) ?? new Set<string>();
    const ids = messageIds.filter((id) => !held.has(id));

    if (ids.length > 0) {
        ids.forEach((id) => held.add(id));
        pending.set(key, held);
    }

    return {
        ids,
        finish() {
            ids.forEach((id) => held.delete(id));
            if (held.size === 0) pending.delete(key);
        },
    };
}
