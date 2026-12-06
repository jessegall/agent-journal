// @vitest-environment happy-dom
import { enableAutoUnmount, flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";
import { declaredStyles } from "@shared/testing/driverStyles";

// The pages visited, each as the last part of its address, and the chats started.
const visited: string[] = [];
const started: Array<Record<string, unknown>> = [];
const loader = vi.hoisted(() => ({ load: vi.fn() }));

vi.mock("@inertiajs/vue3", () => ({
    useProp: () => ({ value: { value: undefined } }),
    Link: { props: ["href"], template: '<a :href="href?.url ?? href"><slot /></a>' },
    usePage: () => ({ url: "/", props: { drivers: declaredStyles, viewer: { id: "user-tabs" } } }),
    router: { reload: vi.fn(),
        on: () => () => undefined,
        // Choosing a chat visits its page, the inbox last in the address; New chat visits its own page.
        visit: (to: { url: string }) => visited.push(to.url.split("/").pop() ?? ""),
        post: (_url: string, body: Record<string, unknown>) => started.push(body),
    },
}));

vi.mock("@shared/loaders", () => ({
    chatFoldedChats: { key: "chat.folded-chats" },
    load: loader.load,
    LoaderCancelled: class extends Error {},
}));

// Each test's bar is taken down after it, so a New chat ask reaches only the bar of the test that sent it.
enableAutoUnmount(afterEach);

const { default: ChatTabs } = await import("./ChatTabs.vue");
const { useOpenChats } = await import("../../../composables/useOpenChats");
const { requestNewChat } = await import("../../../composables/useChatBarRequests");

function agentWithChat(id: string, name: string, sessionStatus = "idle"): AgentOptionData {
    return {
        id,
        name,
        inboxId: `inbox-${id}`,
        isRetired: false,
        sessionId: sessionStatus === "working" ? `session-${id}` : null,
        sessionDriver: "claude-code",
        unreadCount: id === "agent-3" ? 2 : 0,
        status: { sessionStatus, label: sessionStatus, actions: [] },
    } as unknown as AgentOptionData;
}

const agents = [agentWithChat("agent-2", "Agent 2", "working"), agentWithChat("agent-3", "Agent 3")];

function tabsFor(selectedAgentId: string) {
    return mount(ChatTabs, {
        props: {
            agents,
            selectedAgentId,
        },
    });
}

describe("ChatTabs", () => {
    beforeEach(() => {
        visited.length = 0;
        started.length = 0;
        loader.load.mockReset();
        const store = useOpenChats("user-tabs");
        store.chats.agentIds = [];
        store.chats.recent = [];
        store.chats.foldedAgentIds = [];
        store.forgetClosed();
    });

    it("reads the open tabs once, and not again when the same agents arrive as a new list", async () => {
        const { router } = await import("@inertiajs/vue3");
        const reload = vi.mocked(router.reload);
        reload.mockClear();
        const view = tabsFor("agent-2");
        await flushPromises();

        await view.setProps({ agents: agents.map((agent) => ({ ...agent })) });
        await flushPromises();

        const tabReads = reload.mock.calls.filter(([options]) => options?.only?.includes("chatTabAgents"));
        expect(tabReads).toHaveLength(1);
    });

    it("shows each open chat as a tab by its agent's name, the chosen one selected, with its unread count", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const tabs = tabsFor("agent-2");
        await flushPromises();

        expect(tabs.findAll("[data-chat-tab]").map((tab) => tab.attributes("data-chat-tab"))).toEqual([
            "agent-3",
            "agent-2",
        ]);
        expect(tabs.get('[data-chat-tab="agent-2"]').attributes("aria-selected")).toBe("true");
        expect(tabs.get('[data-chat-tab="agent-2"]').text()).toContain("Agent 2");
        expect(tabs.get('[data-chat-tab="agent-3"]').find('[aria-label="2 unread"]').exists()).toBe(true);
    });

    it("shows each tab's state on its driver mark, with no spinner or dot", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const tabs = tabsFor("agent-2");
        await flushPromises();

        expect(tabs.get('[data-chat-tab="agent-2"] [data-agent-state]').attributes()).toMatchObject({
            "data-agent-state": "working",
            "aria-label": "Working",
        });
        expect(tabs.get('[data-chat-tab="agent-3"] [data-agent-state]').attributes("data-agent-state")).toBe("idle");
        expect(tabs.find(".spinner").exists()).toBe(false);
    });

    it("switches to another chat by its tab and with the arrow keys, visiting that chat's page by its inbox", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const tabs = tabsFor("agent-2");

        await tabs.get('[data-chat-tab="agent-3"]').trigger("click");
        await tabs.get('[data-chat-tab="agent-2"]').trigger("keydown", { key: "ArrowRight" });

        expect(visited).toEqual(["inbox-agent-3", "inbox-agent-3"]);
    });

    it("starts the chat of an agent the viewer has none with yet, which opens it", async () => {
        useOpenChats("user-tabs").open("agent-5");
        const tabs = mount(ChatTabs, {
            props: {
                agents: [...agents, { ...agentWithChat("agent-5", "Agent 5"), inboxId: null }],
                    selectedAgentId: "agent-2",
            },
        });

        await tabs.get('[data-chat-tab="agent-5"]').trigger("click");

        expect(started).toEqual([{ agentId: "agent-5" }]);
        expect(visited).toEqual([]);
    });

    it("closes only the tab, offers Undo, and Undo brings it back", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const tabs = tabsFor("agent-2");

        await tabs.get('[data-close-tab="agent-3"]').trigger("click");
        expect(tabs.find('[data-chat-tab="agent-3"]').exists()).toBe(false);
        expect(document.body.textContent).toContain("it keeps working");

        tabs.findComponent({ name: "Toast" }).vm.$emit("undo");
        await flushPromises();
        expect(tabs.find('[data-chat-tab="agent-3"]').exists()).toBe(true);
    });

    it("keeps Undo for the tab of the chat on screen once the next chat's page shows", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const closing = tabsFor("agent-2");

        await closing.get('[data-close-tab="agent-2"]').trigger("click");
        closing.unmount();
        const next = tabsFor("agent-3");
        expect(document.body.textContent).toContain("it keeps working");

        next.findComponent({ name: "Toast" }).vm.$emit("undo");
        await flushPromises();
        expect(next.find('[data-chat-tab="agent-2"]').exists()).toBe(true);
    });

    it("opens a folded active chat from the menu beside the search after switching pages", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const closing = tabsFor("agent-2");
        await closing.get('[data-close-tab="agent-2"]').trigger("click");
        closing.unmount();

        const next = tabsFor("agent-3");
        const trigger = next.get('[aria-label="Folded chats"][aria-haspopup="menu"]');
        expect(next.get("[data-chat-tabs]").element.lastElementChild?.contains(trigger.element)).toBe(true);
        await trigger.trigger("click");
        await next.get('[data-folded-chat="agent-2"]').trigger("click");

        expect(next.find('[data-chat-tab="agent-2"]').exists()).toBe(true);
        expect(visited).toEqual(["inbox-agent-3", "inbox-agent-2"]);
    });

    it("loads a folded chat outside the current agent page when the menu opens", async () => {
        const store = useOpenChats("user-tabs");
        store.open("agent-1");
        store.close("agent-1", "Agent 1");
        loader.load.mockResolvedValue({
            status: "ok",
            value: { agents: [agentWithChat("agent-1", "Agent 1", "working")] },
        });
        const tabs = tabsFor("agent-2");

        await tabs.get('[aria-label="Folded chats"][aria-haspopup="menu"]').trigger("click");
        await flushPromises();
        await tabs.get('[data-folded-chat="agent-1"]').trigger("click");

        expect(loader.load).toHaveBeenCalledWith({ key: "chat.folded-chats" }, { agentIds: ["agent-1"] });
        expect(visited).toEqual(["inbox-agent-1"]);
    });

    it("links New chat to its own page, with the shortcut in its title and not after the label", () => {
        const tabs = tabsFor("agent-2");
        const button = tabs.get("[data-new-chat-tab]");

        expect(button.text()).not.toContain("⌥N");
        expect(button.attributes("title")).toBe("New chat · ⌥N");
        expect(button.attributes("href")).toBe("/chats/new");
    });

    it("visits the New chat page when the chat list's New chat asks the bar", async () => {
        tabsFor("agent-2");

        requestNewChat();
        await flushPromises();

        expect(visited).toEqual(["new"]);
    });

    it("opens the chat list from Find, and when Option+F asks for it, with no caret on any tab", async () => {
        useOpenChats("user-tabs").open("agent-3");
        const tabs = tabsFor("agent-2");
        const find = tabs.get("[data-chat-list-trigger]");

        expect(tabs.find("[data-tab-caret]").exists()).toBe(false);
        expect(find.attributes("aria-label")).toBe("Find a chat or an agent · ⌥F");
        await find.trigger("click");
        await flushPromises();
        expect(find.attributes("aria-expanded")).toBe("true");

        await find.trigger("click");
        window.dispatchEvent(new KeyboardEvent("keydown", { code: "KeyF", altKey: true }));
        await flushPromises();
        expect(find.attributes("aria-expanded")).toBe("true");
    });

    it("opens New chat from the bottom of the chat list", async () => {
        const tabs = tabsFor("agent-2");

        await tabs.get("[data-chat-list-trigger]").trigger("click");
        await flushPromises();
        await tabs.get("[data-new-chat]").trigger("click");
        await flushPromises();

        expect(visited).toEqual(["new"]);
    });
});
