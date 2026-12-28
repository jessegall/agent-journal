// @vitest-environment happy-dom
import { effectScope, ref, shallowRef } from "vue";
import { beforeEach, describe, expect, it } from "vitest";
import type { ChatReplyData } from "@generated/types/chat";
import { useDraft } from "./useDraft";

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
    };

    effectScope().run(() => useDraft(() => chat.value, box));

    return { chat, ...box };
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
});
