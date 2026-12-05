// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import type { ReplyTarget } from "../../../composables/useConversationIntents";

const cleanups: Array<() => void> = [];

const begun: string[] = [];

const sentFiles: File[][] = [];

vi.mock("../../../composables/useConversationIntents", async () => {
    const { useMessageDrafts: drafts } = await import("../../../composables/useMessageDrafts");

    return {
        useConversationIntents: () => ({
            beginSend: (draft: { draftKey: string; text: string; attachments?: File[] }) => {
                begun.push(draft.text);
                sentFiles.push(draft.attachments ?? []);
                drafts().clearSent(draft.draftKey, draft.text);

                return { key: "intent-1" };
            },
            submit: () => undefined,
            lastRefusal: { value: null },
        }),
    };
});
vi.mock("@shared/protectedView", () => ({
    onPurge: (cleanup: () => void) => {
        cleanups.push(cleanup);

        return () => undefined;
    },
}));
vi.mock("@components/button/Button.vue", () => ({
    default: { template: "<button><slot /></button>" },
}));
vi.mock("@components/icon/Icon.vue", () => ({ default: { template: "<i />" } }));
vi.mock("../../../composables/useComposerHeight", () => ({
    useComposerHeight: () => undefined,
}));

const { useMessageDrafts } = await import("../../../composables/useMessageDrafts");
const { default: Composer } = await import("./Composer.vue");

enableAutoUnmount(afterEach);

function mountComposer(replyingTo: ReplyTarget | null = null, workingAgent: object | null = null) {
    return mount(Composer, {
        attachTo: document.body,
        props: {
            draftKey: "user-1/inbox-chat",
            agent: "agent-1",
            addresseeName: "Main agent",
            sessionId: null,
            inboxId: "inbox-chat",
            replyingTo,
            conversationProp: "window_chat_conversation",
            participants: [],
            viewer: "user:user-1",
            workingAgent,
        } as never,
    });
}

describe("Composer", () => {
    it.each(["form", "form > div"])("focuses the textarea when the composer surface %s is clicked", async (surface) => {
        const composer = mountComposer();

        await composer.get(surface).trigger("click");

        expect(document.activeElement).toBe(composer.get("textarea").element);
    });

    it("stops an attach click at the button without focusing the textarea", async () => {
        const composer = mountComposer();
        const attach = composer.get<HTMLButtonElement>('button[aria-label="Attach files"]');
        const onComposerClick = vi.fn();
        composer.element.addEventListener("click", onComposerClick);

        expect(attach.element.disabled).toBe(false);
        await attach.trigger("click");

        expect(onComposerClick).not.toHaveBeenCalled();
        expect(document.activeElement).not.toBe(composer.get("textarea").element);
    });

    it("clears the text at once when Enter sends it, before any answer", async () => {
        const composer = mountComposer();
        await composer.find("textarea").setValue("Hello there");

        await composer.find("textarea").trigger("keydown.enter");

        expect(begun).toContain("Hello there");
        expect((composer.find("textarea").element as HTMLTextAreaElement).value).toBe("");
    });

    it("shows the stored draft once mounted, and a purge empties it and removes the stored draft", async () => {
        useMessageDrafts().write("user-1/inbox-chat", "Half a thought");
        const composer = mountComposer();
        await flushPromises();
        expect((composer.find("textarea").element as HTMLTextAreaElement).value).toBe("Half a thought");

        cleanups.forEach((cleanup) => cleanup());
        await flushPromises();

        expect((composer.find("textarea").element as HTMLTextAreaElement).value).toBe("");
        expect(useMessageDrafts().read("user-1/inbox-chat")).toBe("");
    });

    it("shows the message being answered with a button that stops the reply", async () => {
        const composer = mountComposer({ id: "m1", number: 1, body: "Which plan?" });

        expect(composer.text()).toContain("Which plan?");

        await composer.get('button[aria-label="Stop replying"]').trigger("click");

        expect(composer.emitted("cancelReply")).toHaveLength(1);
    });

    it("sends the files picked with the message and clears them once sent", async () => {
        const composer = mountComposer();
        const picker = composer.get("[data-attach-picker]");
        const file = new File(["hello"], "notes.txt", { type: "text/plain" });
        Object.defineProperty(picker.element, "files", { value: [file], configurable: true });

        await picker.trigger("change");

        expect(composer.get("[data-attached-files]").text()).toContain("notes.txt");

        await composer.find("textarea").setValue("See the notes");
        await composer.find("textarea").trigger("keydown.enter");

        expect(sentFiles.at(-1)).toEqual([file]);
        expect(composer.find("[data-attached-files]").exists()).toBe(false);
    });

    it("offers no Stop while the agent does not work", () => {
        const composer = mountComposer();

        expect(composer.find("[data-stop-turn]").exists()).toBe(false);
    });

});
