import type { ChatEntryData } from "@generated/types/chat";

const announcedInChat = new Map<string, Set<string>>();

/**
 * What the polite region says about new messages and questions by others: each once, by who wrote it. The entries a
 * view first shows are only remembered, and an entry shown again, as a reload brings it, stays quiet.
 */
export function arrivalAnnouncement(viewer: () => string, inbox?: () => string | undefined) {
    const local = new Set<string>();
    let isStarted = false;

    return (entries: ChatEntryData[]): string | null => {
        const id = inbox?.();
        const key = id === undefined ? undefined : viewer() + "/" + id;
        const announced = key === undefined ? local : announcedInChat.get(key) ?? new Set<string>();

        if (key !== undefined) announcedInChat.set(key, announced);
        const fresh = entries.filter((entry) => !announced.has(entry.id));
        fresh.forEach((entry) => announced.add(entry.id));
        for (const id of announced) {
            if (announced.size <= 200) break;
            announced.delete(id);
        }

        if (!isStarted) {
            isStarted = true;

            return null;
        }

        const incoming = fresh.filter(
            (entry) =>
                entry.author !== null &&
                entry.author !== viewer() &&
                (entry.type === "message" || entry.type === "question"),
        );

        if (incoming.length === 0) {
            return null;
        }

        return incoming.map((entry) => `New ${entry.type} from ${entry.authorLabel ?? "someone who left"}.`).join(" ");
    };
}
