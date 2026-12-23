import { isAsked } from "@shared/askedActions";
import { dayTime } from "@shared/format";
import type { ChatPinData } from "@generated/types/chat";

/** Whether the viewer still has to open the pin; over as soon as they pressed it. */
export function isNewPin(pin: ChatPinData): boolean {
    return pin.open !== null && !isAsked(pin.open);
}

/** Where a pin goes, who pinned it and when, on one line. */
export function sourceLineOf(pin: ChatPinData, now: Date): string {
    return [pin.source, pin.authorName, dayTime(pin.pinnedAt, now)].join(" · ");
}
