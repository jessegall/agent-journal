import { forgetStored, keepStoredJson, readStored } from "@shared/browserStorage";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import { ownKey, sharedKey } from "./ownKeys";

const NAME = "chat-draft";

/** How long a reply, a change and files wait in the message box of a chat; the words wait for as long as they stand. */
export const KEPT_MILLISECONDS = 7 * 24 * 60 * 60 * 1000;

/** The change of a message that is open in the box: of a sent one, or by its key of one that is not sent yet. */
export type OpenEdit = {
    key: string | null;
    entry: Pick<ChatMessageEntryData, "id" | "text" | "isEdited"> | null;
    words: string;
};

/** What stands in the message box of a chat, but for its files. */
export type KeptDraft = {
    words: string;
    replyingTo: ChatReplyData | null;
    edit: OpenEdit | null;
};

type StoredDraft = KeptDraft & { keptAt: number };

const EMPTY: KeptDraft = { words: "", replyingTo: null, edit: null };

/** What this browser keeps of the box of the chat; empty when nothing stands in it. */
export function readDraft(chat: string): KeptDraft {
    const kept = readStored("local", ownKey(NAME, chat)) ?? readStored("local", sharedKey(NAME, chat));

    if (kept === null) return EMPTY;

    const draft = draftIn(kept);

    return Date.now() - draft.keptAt < KEPT_MILLISECONDS ? draft : { ...EMPTY, words: draft.words };
}

/** Keeps what stands in the box; one with nothing in it leaves nothing behind. */
export function writeDraft(chat: string, draft: KeptDraft): void {
    const key = ownKey(NAME, chat);
    const earlierKey = sharedKey(NAME, chat);

    if (earlierKey !== key) forgetStored("local", earlierKey);

    if (draft.words === "" && draft.replyingTo === null && draft.edit === null) forgetStored("local", key);
    else keepStoredJson("local", key, { ...draft, keptAt: Date.now() } satisfies StoredDraft);
}

/** The key of the files that stand in the box of the chat. */
export function filesKey(chat: string): string {
    return ownKey(NAME, chat);
}

/** The draft in the stored text; an earlier version kept the words alone, as they are. */
function draftIn(kept: string): StoredDraft {
    try {
        const decoded = JSON.parse(kept) as StoredDraft | null;

        if (typeof decoded === "object" && typeof decoded?.words === "string") return { ...EMPTY, ...decoded };
    } catch {
        // Plain words are no JSON.
    }

    return { ...EMPTY, words: kept, keptAt: Date.now() };
}
