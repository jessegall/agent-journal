import { dayTime } from "@shared/format";
import type { ChatPinData } from "@generated/types/chat";

/** Where a pin goes, who pinned it and when, on one line. */
export function sourceLineOf(pin: ChatPinData, now: Date): string {
    return [pin.source, pin.authorName, dayTime(pin.pinnedAt, now)].join(" · ");
}
