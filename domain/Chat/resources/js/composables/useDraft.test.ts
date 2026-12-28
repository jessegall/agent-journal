// @vitest-environment happy-dom
import { effectScope, ref, shallowRef } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import { offerDraft, useDraft, type ParkedEdit } from "./useDraft";

const sentEntry = { id: "9", text: "A message that was sent", isEdited: false } as ChatMessageEntryData;

function draftOf(key: string) {
    const chat = ref(key);
    const body = ref("");
    const isEditing = ref(false);

    // Like useMessageEdits: the change of a sent message ends with its chat and comes back with its words there.
    const parkEdit = vi.fn((): ParkedEdit | null => {
        if (!isEditing.value) return null;

        isEditing.value = false;

        return { entry: sentEntry, draft: "", words: body.value };
    });
    const resumeEdit = vi.fn(({ words }: ParkedEdit) => {
        isEditing.value = true;
        body.value = words;
    });

    const box = {
        body,
        files: shallowRef<File[]>([]),
        replyingTo: ref<ChatReplyData | null>(null),
        isEditing,
        parkEdit,
        resumeEdit,
        addToKeptDraft: vi.fn(),
    };

    const scope = effectScope();
    const { holdsElsewhere } = scope.run(() => useDraft(() => chat.value, box))!;

    return { chat, scope, holdsElsewhere, ...box };
}

describe("useDraft", () => {
    beforeEach(() => window.localStorage.clear());

    it("gives back what was written before a reload, until it is sent", () => {
        draftOf("a").body.value = "Half a thought";

        const again = draftOf("a");

        expect(again.body.value).toBe("Half a thought");

        again.body.value = "";

        expect(draftOf("a").body.value).toBe("");
    });

    it("keeps the words of each chat apart", () => {
        const { chat, body } = draftOf("a");

        body.value = "For a";
        chat.value = "b";

        expect(body.value).toBe("");

        body.value = "For b";
        chat.value = "a";

        expect(body.value).toBe("For a");
    });

    it("leaves a file and the answered message with their chat, and gives them back there", () => {
        const { chat, files, replyingTo } = draftOf("a");
        const file = new File(["words"], "notes.txt");
        const answered = { id: "1", authorName: "Ada", text: "Shall I?", isByViewer: false };

        files.value = [file];
        replyingTo.value = answered;
        chat.value = "b";

        expect(files.value).toEqual([]);
        expect(replyingTo.value).toBeNull();

        chat.value = "a";

        expect(files.value).toEqual([file]);
        expect(replyingTo.value).toEqual(answered);
    });

    it("leaves the change of a sent message with its chat, with its words, and never keeps them as the draft", () => {
        const { chat, body, isEditing, resumeEdit } = draftOf("a");

        body.value = "Half a thought";
        isEditing.value = true;
        body.value = "A message that was sent";
        chat.value = "b";

        expect(isEditing.value).toBe(false);
        expect(body.value).toBe("");

        expect(draftOf("a").body.value).toBe("Half a thought");

        chat.value = "a";

        expect(isEditing.value).toBe(true);
        expect(body.value).toBe("A message that was sent");
        expect(resumeEdit).toHaveBeenCalledTimes(1);
    });

    it("says whether another chat holds a change of a sent message", () => {
        const { chat, body, isEditing, holdsElsewhere } = draftOf("a");

        isEditing.value = true;
        body.value = "Words of an edit";

        expect(holdsElsewhere.value).toBe(false);

        chat.value = "b";

        expect(holdsElsewhere.value).toBe(true);

        chat.value = "a";

        expect(holdsElsewhere.value).toBe(false);
    });

    it("says whether another chat holds a file or an answered message", () => {
        const { chat, files, replyingTo, holdsElsewhere } = draftOf("a");

        files.value = [new File(["words"], "notes.txt")];

        expect(holdsElsewhere.value).toBe(false);

        chat.value = "b";

        expect(holdsElsewhere.value).toBe(true);

        chat.value = "a";

        expect(holdsElsewhere.value).toBe(false);

        files.value = [];
        replyingTo.value = { id: "1", authorName: "Ada", text: "Shall I?", isByViewer: false };
        chat.value = "b";

        expect(holdsElsewhere.value).toBe(true);
    });

    it("puts offered words in the box that is open, and stores them for one that is not", () => {
        const { chat, scope, body } = draftOf("a");

        body.value = "Half";
        offerDraft("a", "> quote");
        offerDraft("b", "For b");

        expect(body.value).toBe("Half\n\n> quote");

        body.value += "!";

        expect(draftOf("a").body.value).toBe("Half\n\n> quote!");

        chat.value = "b";

        expect(body.value).toBe("For b");

        scope.stop();
        offerDraft("b", "Later");

        expect(draftOf("b").body.value).toBe("For b\n\nLater");
    });

    it("keeps offered words apart from a sent message that is being changed", () => {
        const { body, isEditing, addToKeptDraft } = draftOf("a");

        isEditing.value = true;
        body.value = "The sent words";
        offerDraft("a", "> quote");

        expect(body.value).toBe("The sent words");
        expect(addToKeptDraft).toHaveBeenCalledWith("> quote");
    });
});
