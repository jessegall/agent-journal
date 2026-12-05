// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { ChatEntryData } from "@generated/types/chat";

type PostOptions = {
    async: boolean;
    only: string[];
    preserveState: boolean;
    optimistic?: unknown;
    headers: Record<string, string>;
    onSuccess: (page: { flash: Record<string, unknown> }) => void;
    onError: (errors: Record<string, string>) => void;
    onNetworkError: () => boolean;
    onFinish: () => void;
};

const reloads: Array<{ only?: string[]; onSuccess?: () => void }> = [];
let keyCount = 0;
const posts: Array<{
    url: string;
    data: Record<string, unknown>;
    options: PostOptions;
}> = [];

vi.mock("@inertiajs/vue3", () => ({
    router: {
        post: (url: string, data: Record<string, unknown>, options: PostOptions) => posts.push({ url, data, options }),
        reload: (options: { only?: string[]; onSuccess?: () => void }) => reloads.push(options),
    },
}));
vi.mock("@shared/requestId", () => ({ newRequestId: () => `key-${++keyCount}` }));
vi.mock("@shared/protectedView", () => ({ onPurge: () => () => undefined }));
vi.mock("@generated/routes/chat", () => ({
    send: () => ({ url: "/chat/messages", method: "post" }),
    reply: () => ({ url: "/chat/messages/reply", method: "post" }),
}));

const { useConversationIntents } = await import("./useConversationIntents");
const { notifyChatAccessEnded } = await import("@shared/chatAccess");
const { useMessageDrafts } = await import("./useMessageDrafts");

let scope = 0;

/**
 * The draft as the composer holds it once the text was typed.
 */
function draft(text: string) {
    useMessageDrafts().write(`user-${scope}/inbox-chat`, text);

    return {
        draftKey: `user-${scope}/inbox-chat`,
        text,
        agent: "agent-1",
        expectedSessionId: "session-1",
        inboxId: "inbox-chat",
    };
}

function entry(id: string): ChatEntryData {
    return { id, type: "message" } as ChatEntryData;
}

function ownerOf() {
    return useConversationIntents(`user-${scope}/inbox-chat`);
}

describe("useConversationIntents", () => {
    beforeEach(() => {
        scope++;
        posts.length = 0;
        reloads.length = 0;
    });

    it("posts through Inertia under its key, reading back only the conversation prop, with no optimistic update", () => {
        const owner = ownerOf();
        const intent = owner.beginSend(draft("Hello"));

        owner.submit(intent, "window_chat_conversation");

        expect(posts[0].url).toBe("/chat/messages");
        expect(posts[0].options).toMatchObject({
            async: true,
            only: ["window_chat_conversation"],
            preserveState: true,
            headers: { "Idempotency-Key": intent.key },
        });
        expect(posts[0].options.optimistic).toBeUndefined();
        expect(useMessageDrafts().read(`user-${scope}/inbox-chat`)).toBe("");
    });

    it("forgets a lost chat: its pending send, its draft, and nothing restores into it later", () => {
        const owner = ownerOf();
        const intent = owner.beginSend(draft("Hello"));
        owner.submit(intent, "window_chat_conversation");

        notifyChatAccessEnded("inbox-chat");
        posts[0].options.onError({ body: "Refused" });
        useMessageDrafts().write(`user-${scope}/inbox-chat`, "Typed after");

        expect(owner.intents).toHaveLength(0);
        expect(useMessageDrafts().read(`user-${scope}/inbox-chat`)).toBe("");
    });

    it("posts at the chat inbox under the same request key it sends again on a retry", () => {
        const owner = ownerOf();
        const intent = owner.beginSend(draft("Hello"));

        owner.submit(intent, "window_chat_conversation");
        owner.finishTransport(intent);
        owner.retry(intent, "window_chat_conversation");

        expect(posts[0].data).toMatchObject({ inboxId: "inbox-chat" });
        expect(posts[0].options.headers).toEqual({ "Idempotency-Key": intent.key });
        expect(posts[1].options.headers).toEqual({ "Idempotency-Key": intent.key });
    });

    it("keeps a confirmed send across an older read, and lets a read begun after it decide", () => {
        const owner = ownerOf();
        const intent = owner.beginSend(draft("Hello"));
        owner.submit(intent, "page");

        posts[0].options.onSuccess({ flash: {} });
        posts[0].options.onFinish();

        expect(intent.status).toBe("confirmed");
        expect(owner.rows([]).map((shown) => shown.kind)).toEqual(["intent"]);
        expect(reloads.at(-1)?.only).toEqual(["chat"]);
        reloads.at(-1)?.onSuccess?.();
        expect(owner.rows([])).toEqual([]);
        expect(owner.isSending()).toBe(false);
    });

    it("leaves a lost answer unknown once a read begun after it is applied, still shown after the entries", () => {
        const owner = ownerOf();
        const lost = owner.beginSend(draft("Lost"));
        owner.submit(lost, "page");

        posts[0].options.onNetworkError();
        expect(lost.status).toBe("uncertain");
        reloads.at(-1)?.onSuccess?.();
        owner.settle();

        expect(lost.status).toBe("unknown");
        expect(owner.rows([entry("message-1")]).map((shown) => shown.kind)).toEqual(["entry", "intent"]);
    });

    it("takes away only the refused row, offers its text, and shows the second send only as sending", () => {
        const owner = ownerOf();
        const first = owner.beginSend(draft("First"));
        owner.submit(first, "page");
        const second = owner.beginSend(draft("Second"));
        owner.submit(second, "page");

        posts[0].options.onError({
            session: "The agent now runs another session.",
        });

        expect(first.key).not.toBe(second.key);
        expect(owner.rows([]).map((shown) => shown.kind === "intent" && shown.intent.text)).toEqual(["Second"]);
        // The second send is still out: it shows once, as sending, never as not delivered.
        expect(owner.recoveryEntries().map((entry) => entry.text)).toEqual(["First"]);
        expect(owner.refusalOf(first.key)).toBe("The agent now runs another session.");
    });

    it("keeps why the last send was refused for its composer to show, until the next send begins", () => {
        const owner = ownerOf();
        const refused = owner.beginSend(draft("Reply with OK"));
        owner.submit(refused, "page");
        const reason = "Choose a driver for this session.";

        posts[0].options.onError({ driver: reason });

        expect(owner.lastRefusal.value).toBe(reason);

        owner.beginSend(draft("Again"));

        expect(owner.lastRefusal.value).toBeNull();
    });
});
