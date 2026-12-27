import { nextTick, ref, type Ref } from "vue";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import { isMessage, type ChatEntry } from "../chatEntries";
import type { useSendQueue } from "./useSendQueue";

type MessageDraftOptions = {
    entries: () => readonly ChatEntry[];
    mayWrite: () => boolean;
    body: Ref<string>;
    files: Ref<File[]>;
    focus: () => void;
    queue: Pick<ReturnType<typeof useSendQueue>, "refusedMessage" | "dropRefused">;
};

const REPLY_TEXT_LENGTH = 140;

/** What goes in the message being written beside the typed words: files, quotes, and the message it answers. */
export function useMessageDraft({ entries, mayWrite, body, files, focus, queue }: MessageDraftOptions) {
    const { refusedMessage, dropRefused } = queue;
    const replyingTo = ref<ChatReplyData | null>(null);

    function addFiles(added: File[]): void {
        if (!mayWrite()) return;

        files.value = [...files.value, ...added];
        focus();
    }

    /** Takes a refused message back into the box, under what stands there already. */
    function putBackRefused(key: string): void {
        const message = refusedMessage(key);

        if (message === undefined) return;

        body.value = body.value === "" ? message.body : `${body.value}\n\n${message.body}`;
        files.value = [...files.value, ...message.files];
        replyingTo.value = replyingTo.value ?? message.replyTo;
        dropRefused(key);
        void nextTick(focus);
    }

    function replyTo(entry: ChatMessageEntryData): void {
        replyingTo.value = {
            id: entry.id,
            authorName: entry.author.name,
            text: readableTextOf(entry).replace(/\s+/g, " ").slice(0, REPLY_TEXT_LENGTH),
            isByViewer: entry.isByViewer,
        };
        void nextTick(focus);
    }

    /** The message this one answers, which it answers no more after that. */
    function takeReply(): ChatReplyData | null {
        const answered = replyingTo.value;

        replyingTo.value = null;

        return answered;
    }

    function quote(entry: ChatMessageEntryData): void {
        addQuote(readableTextOf(entry));
    }

    function quoteWords(messageId: string, words: string): void {
        const entry = entries()
            .filter(isMessage)
            .find(({ id }) => id === messageId);

        if (entry === undefined) return;

        addQuote(words);
        replyTo(entry);
    }

    function addQuote(text: string): void {
        const quoted = text
            .split("\n")
            .map((line) => `> ${line}`)
            .join("\n");

        body.value = body.value === "" ? `${quoted}\n\n` : `${body.value}\n\n${quoted}\n\n`;
        void nextTick(focus);
    }

    return { replyingTo, addFiles, putBackRefused, replyTo, takeReply, quote, quoteText: addQuote, quoteWords };
}

/** The words of the message as the page shows them, without the marks of markdown; the viewer's own stay as typed. */
function readableTextOf(entry: ChatMessageEntryData): string {
    if (entry.isByViewer) return entry.text;

    const shown = document.querySelector<HTMLElement>(`#message-${entry.id} [data-message-text]`);

    return shown?.innerText.trim() || entry.text;
}
