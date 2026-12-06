export type ChatReadingPosition = { entryId: string; top: number };

export function readingPosition(log: HTMLElement): ChatReadingPosition | undefined {
    if (log.scrollHeight - log.clientHeight - log.scrollTop <= 8) return undefined;

    const viewport = log.getBoundingClientRect();
    const item = [...log.querySelectorAll<HTMLElement>("[data-history-entry]")].find((entry) => {
        const bounds = entry.getBoundingClientRect();
        return bounds.bottom > viewport.top && bounds.top < viewport.bottom;
    });
    const entryId = item?.dataset.historyEntry;

    if (item === undefined || entryId === undefined) return undefined;

    return { entryId, top: item.getBoundingClientRect().top - viewport.top };
}

export function restoreReadingPosition(log: HTMLElement, position: ChatReadingPosition): void {
    const item = log.querySelector<HTMLElement>('[data-history-entry="' + CSS.escape(position.entryId) + '"]');

    if (item !== null) {
        log.scrollTop += item.getBoundingClientRect().top - log.getBoundingClientRect().top - position.top;
    }
}
