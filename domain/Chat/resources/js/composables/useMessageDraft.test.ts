// @vitest-environment happy-dom
import { nextTick, ref } from "vue";
import { describe, expect, it, vi } from "vitest";
import type { ChatMessageEntryData } from "@generated/types/chat";
import type { ChatEntry } from "../chatEntries";
import { useMessageDraft } from "./useMessageDraft";

const report = {
    id: "m1",
    type: "message",
    text: "All **tests** pass.\nShip it?",
    author: { name: "Ada" },
    isByViewer: true,
} as ChatMessageEntryData;

function draftWith({ words = "", mayWrite = true } = {}) {
    const body = ref(words);
    const files = ref<File[]>([]);
    const focus = vi.fn();
    const dropRefused = vi.fn();
    const refused = { key: "k1", chat: "c1", body: "Refused words", files: [new File([], "log.txt")], replyTo: null };

    const draft = useMessageDraft({
        entries: () => [report as ChatEntry],
        mayWrite: () => mayWrite,
        body,
        files,
        focus,
        queue: { refusedMessage: (key) => (key === "k1" ? refused : undefined), dropRefused },
    });

    return { body, files, focus, dropRefused, ...draft };
}

describe("useMessageDraft", () => {
    it("quotes words of a message under what stands there and answers that message once", async () => {
        const draft = draftWith({ words: "First." });

        draft.quoteWords("m1", "Ship it?");
        await nextTick();

        expect(draft.body.value).toBe("First.\n\n> Ship it?\n\n");
        expect(draft.takeReply()).toMatchObject({ id: "m1", authorName: "Ada" });
        expect(draft.takeReply()).toBeNull();
        expect(draft.focus).toHaveBeenCalled();
    });

    it("quotes every line of a whole message and leaves one that is gone alone", () => {
        const draft = draftWith();

        draft.quoteWords("gone", "Words");
        draft.quote(report);

        expect(draft.body.value).toBe("> All **tests** pass.\n> Ship it?\n\n");
        expect(draft.replyingTo.value).toBeNull();
    });

    it("puts a refused message back with its files", () => {
        const draft = draftWith({ words: "Newer words" });

        draft.putBackRefused("gone");
        draft.putBackRefused("k1");

        expect(draft.body.value).toBe("Newer words\n\nRefused words");
        expect(draft.files.value.map(({ name }) => name)).toEqual(["log.txt"]);
        expect(draft.dropRefused).toHaveBeenCalledExactlyOnceWith("k1");
    });

    it("takes no files where the reader may not write", () => {
        const draft = draftWith({ mayWrite: false });

        draft.addFiles([new File([], "log.txt")]);

        expect(draft.files.value).toEqual([]);
    });
});
