// @vitest-environment happy-dom
import { effectScope, ref, shallowRef, type EffectScope } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { memoryFiles } from "@shared/testing/memoryFiles";
import type { ChatMessageEntryData, ChatReplyData } from "@generated/types/chat";
import type { ParkedEdit } from "./useDraft";

vi.mock("@inertiajs/vue3", () => ({ usePage: () => ({ props: { viewer: { id: "me" } } }) }));
vi.mock("@shared/fileStorage", async () => (await import("@shared/testing/memoryFiles")).memoryFiles);

const { offerDraft, useDraft } = await import("./useDraft");

const sentEntry = { id: "9", text: "A message that was sent", isEdited: false } as ChatMessageEntryData;

const scopes: EffectScope[] = [];

function draftOf(key: string) {
    const chat = ref(key);
    const body = ref("");
    const isEditing = ref(false);

    // Like useMessageEdits: the change of a sent message ends with its chat and comes back with its words there.
    let draftBehind = "";
    const openEdit = (): ParkedEdit | null =>
        isEditing.value ? { key: null, entry: sentEntry, draft: draftBehind, words: body.value } : null;
    const startEdit = (): void => {
        draftBehind = body.value;
        isEditing.value = true;
    };
    const parkEdit = (): void => {
        isEditing.value = false;
    };
    const resumeEdit = vi.fn(({ words, draft }: ParkedEdit) => {
        draftBehind = draft;
        isEditing.value = true;
        body.value = words;
    });

    const box = {
        body,
        files: shallowRef<File[]>([]),
        replyingTo: ref<ChatReplyData | null>(null),
        isEditing,
        openEdit,
        parkEdit,
        resumeEdit,
        addToKeptDraft: vi.fn(),
    };

    const scope = effectScope();
    scopes.push(scope);
    const { losesFiles } = scope.run(() => useDraft(() => chat.value, box))!;

    return { chat, scope, losesFiles, startEdit, ...box };
}

describe("useDraft", () => {
    afterEach(() => scopes.splice(0).forEach((scope) => scope.stop()));

    beforeEach(() => {
        window.localStorage.clear();
        memoryFiles.kept.clear();
        memoryFiles.isRefused = false;
    });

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
        const { chat, body, isEditing, startEdit } = draftOf("a");

        body.value = "Half a thought";
        startEdit();
        body.value = "A message that was sent";
        chat.value = "b";

        expect(isEditing.value).toBe(false);
        expect(body.value).toBe("");

        chat.value = "a";

        expect(isEditing.value).toBe(true);
        expect(body.value).toBe("A message that was sent");
    });

    it("gives back the answered message, the files and an open change after a reload", async () => {
        const answered = { id: "1", authorName: "Ada", text: "Shall I?", isByViewer: false };
        const file = new File(["words"], "notes.txt");
        const { body, files, replyingTo, startEdit } = draftOf("a");

        body.value = "Half a thought";
        files.value = [file];
        replyingTo.value = answered;
        startEdit();
        body.value = "A better message";

        const again = draftOf("a");

        expect(again.body.value).toBe("A better message");
        expect(again.isEditing.value).toBe(true);
        expect(again.resumeEdit.mock.calls[0][0]).toMatchObject({ draft: "Half a thought", entry: { id: "9" } });
        expect(again.replyingTo.value).toEqual(answered);
        await vi.waitFor(() => expect(again.files.value).toEqual([file]));
    });

    it("keeps nothing of a box that was sent, and after a week only the words", async () => {
        const answered = { id: "1", authorName: "Ada", text: "Shall I?", isByViewer: false };
        const sent = draftOf("a");

        sent.body.value = "Hello";
        sent.files.value = [new File(["words"], "notes.txt")];
        sent.body.value = "";
        sent.files.value = [];

        expect(window.localStorage).toHaveLength(0);
        expect(memoryFiles.kept.size).toBe(0);

        const old = draftOf("b");

        old.body.value = "Still here";
        old.replyingTo.value = answered;

        vi.useFakeTimers({ now: Date.now() + 8 * 24 * 60 * 60 * 1000 });

        const again = draftOf("b");

        expect([again.body.value, again.replyingTo.value]).toEqual(["Still here", null]);
        vi.useRealTimers();
    });

    it("still finds the words an earlier version kept", () => {
        window.localStorage.setItem("private:chat-draft:a", "From before the update");

        expect(draftOf("a").body.value).toBe("From before the update");
    });

    it("says that a reload loses files only when the browser refuses to keep them", async () => {
        const { files, losesFiles } = draftOf("a");

        files.value = [new File(["words"], "notes.txt")];
        await vi.waitFor(() => expect(memoryFiles.kept.size).toBe(1));

        expect(losesFiles.value).toBe(false);

        memoryFiles.isRefused = true;
        files.value = [...files.value, new File(["more"], "more.txt")];

        await vi.waitFor(() => expect(losesFiles.value).toBe(true));

        files.value = [];
        await vi.waitFor(() => expect(losesFiles.value).toBe(false));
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
