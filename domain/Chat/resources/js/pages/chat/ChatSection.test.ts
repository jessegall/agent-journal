// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { computed, defineComponent, h } from "vue";
import type { PropType } from "vue";
import { provideHostKey } from "@shared/hostKey";
import type { ChatMembersData, ConversationHeaderData } from "@generated/types/chat";

type Reload = { only: string[]; headers?: Record<string, string> };

const reloads: Reload[] = [];
const pageProps: Record<string, unknown> = {};

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        component: "chat/Chat",
        url: "/chat/agents/agent-2",
        props: { viewer: { id: "user-chat" }, drivers: [] },
    }),
    useProp: (name: string) => ({ value: computed(() => pageProps[name]) }),
    router: { reload: (options: Reload) => reloads.push(options), on: () => () => undefined },
}));
vi.mock("./ChatPane.vue", () => ({
    default: {
        props: ["chat"],
        template:
            '<section data-pane :data-agent="chat.selectedAgentId" :data-unread="chat.conversation?.unreadCount">{{ chat.conversation?.agentId }}</section>',
    },
}));

const { default: ChatSection } = await import("./ChatSection.vue");

function headerOf(selectedAgentId: string): ConversationHeaderData {
    return {
        selectedAgents: [
            { id: "agent-2", sessionId: null },
            { id: "agent-3", sessionId: null },
        ],
        selectedAgentId,
        selectedInboxId: `inbox-${selectedAgentId}`,
        sessionId: null,
        label: "Chat",
        viewer: "user:user-chat",
        canCreateChats: true,
    } as unknown as ConversationHeaderData;
}

function readPageProps(unreadCount: number, debugLines?: unknown[]): void {
    pageProps.members = { participants: [], canEditParticipants: false, capabilities: {} } as unknown as ChatMembersData;
    pageProps.unreadCount = unreadCount;
    pageProps.runningCommand = null;
    pageProps.debugLines = debugLines;
}

function mountOnChatPage(conversation: ConversationHeaderData) {
    return mount(
        defineComponent({
            props: { conversation: { type: Object as PropType<ConversationHeaderData>, required: true } },
            setup(props) {
                provideHostKey("conversation");

                return () => h(ChatSection, { conversation: props.conversation });
            },
        }),
        { props: { conversation } },
    );
}

enableAutoUnmount(afterEach);

describe("ChatSection", () => {
    beforeEach(() => {
        reloads.length = 0;
        readPageProps(0);
    });

    it("shows the chosen chat alone and reads no other", async () => {
        const chat = mountOnChatPage(headerOf("agent-2"));
        await flushPromises();

        expect(chat.findAll("[data-pane]")).toHaveLength(1);
        expect(chat.get("[data-pane]").text()).toBe("agent-2");
        expect(reloads).toEqual([]);
    });

    it("shows the unread count of its own prop", async () => {
        readPageProps(3);
        const chat = mountOnChatPage(headerOf("agent-2"));
        await flushPromises();

        expect(chat.get("[data-pane]").attributes("data-unread")).toBe("3");
    });

    it("asks for the diagnostics alone when the viewer shows them", async () => {
        const chat = mountOnChatPage(headerOf("agent-2"));
        await flushPromises();

        await chat.get("[data-show-diagnostics]").trigger("click");

        expect(reloads).toEqual([{ only: ["debugLines"] }]);
    });

    it("offers no diagnostics action once they are loaded", async () => {
        readPageProps(0, []);
        const chat = mountOnChatPage(headerOf("agent-2"));
        await flushPromises();

        expect(chat.find("[data-show-diagnostics]").exists()).toBe(false);
    });
});
