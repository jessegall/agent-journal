// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentOptionData, ConversationHeaderData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ url: "/", props: { drivers: [], viewer: { id: "user-1" } } }),
    router: { reload: () => undefined },
}));
vi.mock("./partials/ChatTabs.vue", () => ({ default: { name: "ChatTabs", template: "<div data-chat-tabs />" } }));

const { default: SelectedAgent } = await import("./SelectedAgent.vue");

function chatWith(agent: Partial<AgentOptionData>): ConversationHeaderData {
    return {
        selectedAgents: [
            {
                id: "agent-1",
                name: "Agent 1",
                status: { sessionStatus: "idle", label: "Idle", reason: null, actions: [] },
                ...agent,
            },
        ],
        selectedAgentId: "agent-1",
    } as unknown as ConversationHeaderData;
}

describe("SelectedAgent", () => {
    it("is the chat bar's tabs alone: no agent picker, status or session actions of its own", () => {
        const bar = mount(SelectedAgent, { props: chatWith({}) });

        expect(bar.find("[data-chat-tabs]").exists()).toBe(true);
        expect(bar.find("[data-chat-list-trigger]").exists()).toBe(false);
        expect(bar.text()).not.toContain("Agent 1");
        expect(bar.get("[aria-live]").text()).toBe("Idle");
        expect(bar.text().replace(bar.get("[aria-live]").text(), "")).not.toContain("Idle");
    });
});
