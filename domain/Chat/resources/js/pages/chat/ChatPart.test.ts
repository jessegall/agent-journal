// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { PropType } from "vue";
import { provideHostProp } from "@library/hostProp";
import { CHAT_DOCK_HEADER } from "../../chatReload";
import type { ChatData, ConversationData } from "@generated/types/chat";

type Reload = { only: string[]; headers?: Record<string, string> };

const reloads: Reload[] = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        component: "chat/Chat",
        url: "/chat/agents/agent-2",
        props: { viewer: { id: "user-chat" }, drivers: [] },
    }),
    router: { reload: (options: Reload) => reloads.push(options), on: () => () => undefined },
}));
vi.mock("./partials/ChatPane.vue", () => ({
    default: {
        props: ["chat", "loadMore"],
        template:
            '<section data-pane :data-agent="chat.selectedAgentId" @click="loadMore(\'page-2\')">{{ chat.conversation?.agentId }}</section>',
    },
}));
vi.mock("./partials/TerminalModal.vue", () => ({
    default: { template: "<div />" },
}));

const { default: ChatPart } = await import("./ChatPart.vue");

function chatWith(selectedAgentId: string): ChatData {
    return {
        agents: [
            { id: "agent-2", sessionId: null },
            { id: "agent-3", sessionId: null },
        ],
        selectedAgentId,
        conversation: { agentId: selectedAgentId, inboxId: `inbox-${selectedAgentId}` } as unknown as ConversationData,
    } as unknown as ChatData;
}

function mountOnChatPage(data: ChatData) {
    return mount(
        defineComponent({
            props: { data: { type: Object as PropType<ChatData>, required: true } },
            setup(props) {
                provideHostProp("chat");

                return () => h(ChatPart, { ...props.data });
            },
        }),
        { props: { data } },
    );
}

enableAutoUnmount(afterEach);

describe("ChatPart", () => {
    beforeEach(() => {
        reloads.length = 0;
    });

    it("shows the chosen chat alone and reads no other", async () => {
        const chat = mountOnChatPage(chatWith("agent-2"));
        await flushPromises();

        expect(chat.findAll("[data-pane]")).toHaveLength(1);
        expect(chat.get("[data-pane]").text()).toBe("agent-2");
        expect(reloads).toEqual([]);
    });

    it("reads the dock's next page by reloading the chat prop alone, the page named in the chat's header", async () => {
        const chat = mountOnChatPage(chatWith("agent-2"));
        await flushPromises();

        await chat.get("[data-pane]").trigger("click");

        expect(reloads).toHaveLength(1);
        expect(reloads[0]).toMatchObject({ only: ["chat"], headers: { [CHAT_DOCK_HEADER]: "page-2" } });
    });
});
