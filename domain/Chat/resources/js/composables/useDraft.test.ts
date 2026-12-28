// @vitest-environment happy-dom
import { effectScope, ref, shallowRef } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatReplyData } from "@generated/types/chat";
import { offerDraft, useDraft } from "./useDraft";

function draftOf(key: string) {
    const chat = ref(key);

    const box = {
        body: ref(""),
        files: shallowRef<File[]>([]),
        replyingTo: ref<ChatReplyData | null>(null),
        isEditing: ref(false),
        dropEdit: () => {
            box.isEditing.value = false;
        },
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

    it("ends the change of a sent message with its chat, and never keeps its words as a draft", () => {
        const { chat, body, isEditing } = draftOf("a");

        body.value = "Half a thought";
        isEditing.value = true;
        body.value = "A message that was sent";
        chat.value = "b";

        expect(isEditing.value).toBe(false);
        expect(body.value).toBe("");

        chat.value = "a";

        expect(body.value).toBe("Half a thought");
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
