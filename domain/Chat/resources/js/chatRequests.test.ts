// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, it, vi } from "vitest";
import type { ChatConversation } from "./composables/useChatWindow";
import { holdsContract, RECORDED } from "@shared/testing/pageRequests";
import type { SentRequest } from "@shared/testing/pageRequests";

const sent: SentRequest[] = vi.hoisted(() => []);

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/pageRequests")).recordingInertia(sent));
vi.mock("@shared/requestId", () => ({ newRequestId: () => "request-1" }));

const { sendReaction } = await import("./reactions");
const { useConversationIntents } = await import("./composables/useConversationIntents");

const member = `user:${RECORDED.member}`;

const conversation = {
    inboxId: RECORDED.inbox,
    viewer: "user:owner",
    participants: [
        { actor: "user:owner", label: "Ada", driver: null, role: "owner" },
        { actor: member, label: "Bea", driver: null, role: "member" },
    ],
    capabilities: { canAdd: true, canRemove: true, canTransfer: true, canLeave: false, canClose: true },
} as unknown as ChatConversation;

function last(): SentRequest | undefined {
    return sent.at(-1);
}

describe("the Inertia posts of the chat, as the page sends them", () => {
    it("sends a message", () => {
        const owner = useConversationIntents("chat-requests");
        const intent = owner.beginSend({
            draftKey: "chat-requests",
            text: "Hello",
            agent: null,
            expectedSessionId: null,
            inboxId: RECORDED.inbox,
        });
        owner.submit(intent, "conversation");

        holdsContract("chat-send", last());
    });

    it("reacts to a message", () => {
        sendReaction(RECORDED.inbox, RECORDED.message, "👍", "conversation");

        holdsContract("chat-react", last());
    });
});
