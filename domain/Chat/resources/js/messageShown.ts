import type { ChatMessageEntryData, MissedReplyData } from "@generated/types/chat";

/** The broadcast of a message an agent wrote or changed in a chat. */
export const MESSAGE_SHOWN = ".ChatMessageShown";

/** The message as the viewer sees it; the chat alone when it was too big to send. */
export type MessageShown =
    | { inboxId: string; entry: ChatMessageEntryData; missedReply: MissedReplyData | null }
    | { inboxId: string; entry?: undefined; missedReply?: undefined };
