import type { RequestLogListItemData } from "@generated/types/settings";

/** The colour class of a status: 2xx green, 3xx grey, 4xx amber and 5xx red. */
export function statusTone(status: number): string {
    if (status >= 500) return "text-danger";
    if (status >= 400) return "text-warn";
    if (status >= 300) return "text-text-3";

    return "text-ok";
}

/** Who asked, as the log names it. */
export function actorLabel(item: RequestLogListItemData): string {
    return item.actorType === null ? "No actor" : `${item.actorType} ${item.actorId?.slice(-6) ?? ""}`.trim();
}
