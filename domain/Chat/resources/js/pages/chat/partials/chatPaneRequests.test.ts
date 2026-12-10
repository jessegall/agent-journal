// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import type { ChatWindow } from "../../../composables/useChatWindow";
import { holdsContract, RECORDED } from "@shared/testing/pageRequests";
import type { SentRequest } from "@shared/testing/pageRequests";

const sent: SentRequest[] = vi.hoisted(() => []);
const revealedProps = ref(new Set<string>());

vi.mock("@inertiajs/vue3", async () => (await import("@shared/testing/pageRequests")).recordingInertia(sent));
vi.mock("@shared/notifications", () => ({
    LEASE_MILLISECONDS: 30_000,
    useNotifications: () => ({}),
}));
vi.mock("@shared/protectedView", () => ({
    isRevealed: (prop: string) => revealedProps.value.has(prop),
    onPurge: () => () => undefined,
}));
vi.mock("../../../composables/useConversationIntents", () => ({
    useConversationIntents: () => ({
        confirmedIds: () => [],
        rows: (entries: unknown[]) => entries.map((entry) => ({ kind: "entry", entry })),
        settle: () => undefined,
        recoveryEntries: () => [],
        refusalOf: () => "",
        announcement: { value: "" },
    }),
}));
vi.mock("../../../composables/useChatTimeline", async () => {
    const { computed, ref } = await import("vue");

    return {
        useChatTimeline: (conversation: {
            value?: { entries?: { message: { id: string; isReadByViewer: boolean } }[] };
        }) => ({
            entries: computed(() => conversation.value?.entries ?? []),
            scope: ref({ history: "chatHistory_test", dock: "dockCards_test" }),
            scroller: ref(null),
            ready: ref(true),
            parameters: ref({}),
            arrivals: ref([]),
            receiptIds: ref([]),
            readReceipts: ref([]),
            failed: ref(false),
            anchored: ref(false),
            restore: ref(undefined),
            showingNewer: ref(false),
            accessEnded: ref(false),
        }),
    };
});
vi.mock("./MessageList.vue", () => ({ default: { name: "MessageList", template: '<ol aria-label="Messages" />' } }));
vi.mock("./DockStack.vue", () => ({ default: { template: "<div />" } }));
vi.mock("./Composer.vue", () => ({ default: { template: '<form aria-label="Composer" />' } }));
vi.mock("./ConversationMenu.vue", () => ({ default: { template: "<div />" } }));
vi.mock("./ChatRoster.vue", () => ({ default: { template: "<div />" } }));
vi.mock("./AgentSessionActions.vue", () => ({ default: { template: "<div />" } }));

const { default: ChatPane } = await import("../ChatPane.vue");

const PROP = "window_chat_conversation";

// The owner's group chat with one message the owner has not read yet.
const chat = {
    selectedAgents: [],
    selectedAgentId: null,
    canCreateChats: false,
    conversation: {
        inboxId: RECORDED.inbox,
        agentId: null,
        viewer: "user:owner",
        participants: [],
        capabilities: { canAdd: false, canRemove: false, canTransfer: false, canLeave: false, canClose: false },
        sessionId: null,
        sessionGeneration: 0,
        dock: { cards: [], hasMore: null },
        debugLines: [],
        entries: [
            {
                id: RECORDED.message,
                type: "message",
                author: `user:${RECORDED.member}`,
                authorLabel: "Bea",
                message: { id: RECORDED.message, isReadByViewer: false },
            },
        ],
    },
} as unknown as ChatWindow;

function pane() {
    return mount(ChatPane, {
        props: {
            chat,
            protectedProp: PROP,
            unreadProp: "unreadCount",
        },
    });
}

describe("the Inertia posts of the chat pane, as the page sends them", () => {
    it("sends the read request for visible messages", async () => {
        const shown = pane();
        revealedProps.value = new Set([PROP]);
        await flushPromises();
        shown.findComponent({ name: "MessageList" }).vm.$emit("seen", [RECORDED.message]);
        holdsContract("chat-read", sent.at(-1));
        shown.unmount();
    });
});
