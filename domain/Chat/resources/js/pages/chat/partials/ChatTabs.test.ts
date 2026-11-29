// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";
import { declaredLooks } from "@library/testing/driverLooks";

// The chats chosen, each as the agent its reload named and the props it read.
const visited: string[] = [];
const reloaded: string[][] = [];
let chatIsShown = true;

vi.mock("@library/useWindowQuery", async (importOriginal) => ({
  ...await importOriginal<typeof import("@library/useWindowQuery")>(),
  isWindowShown: () => chatIsShown,
}));

const created: Array<{ url: string; body: Record<string, unknown> }> = [];

vi.mock("@inertiajs/vue3", () => ({
  Link: { template: "<a><slot /></a>" },
  usePage: () => ({ url: "/", props: { drivers: declaredLooks, viewer: { id: "user-tabs" } } }),
  router: {
    // A reload that names an agent visits its chat; the New chat dialog's reload of its start locations names none.
    reload: (options: { only: string[]; data?: { agent?: string } }) => {
      if (options.data?.agent !== undefined) {
        visited.push(options.data.agent);
      }

      reloaded.push(options.only);
    },
  },
}));
// The server makes the new chat's agent and flashes its id back.
vi.mock("@library/keyedPost", () => ({
  keyedPost: (
    url: string,
    body: Record<string, unknown>,
    _key: string,
    outcome: { onAccepted: (flash: Record<string, unknown>) => void; onFinish?: () => void },
  ) => {
    created.push({ url, body });
    outcome.onAccepted({ createdAgentId: "agent-4" });
    outcome.onFinish?.();
  },
}));

const { default: ChatTabs } = await import("./ChatTabs.vue");
const { useOpenChats } = await import("../../../composables/useOpenChats");
const { requestChatList, requestNewChat } = await import("../../../composables/useChatBarAsks");

function mainAgent(id: string, name: string, sessionState = "idle"): AgentOptionData {
  return {
    id,
    name,
    isMain: true,
    isRetired: false,
    sessionId: null,
    sessionDriver: "claude-code",
    unreadCount: id === "agent-3" ? 2 : 0,
    status: { sessionState, label: sessionState, actions: [] },
  } as unknown as AgentOptionData;
}

const agents = [mainAgent("agent-2", "Agent 2", "working"), mainAgent("agent-3", "Agent 3")];

function tabsFor(selectedAgentId: string, columnAgentIds: string[] = []) {
  return mount(ChatTabs, {
    props: {
      agents,
      nextAgents: null,
      selectedAgentId,
      columnAgentIds,
    },
  });
}

describe("ChatTabs", () => {
  beforeEach(() => {
    visited.length = 0;
    chatIsShown = true;
    reloaded.length = 0;
    created.length = 0;
    const store = useOpenChats("user-tabs");
    store.chats.agentIds = [];
    store.chats.recent = [];
    store.showColumns(1);
  });

  it("shows each open main agent as a tab, the chosen one selected, with its unread count", async () => {
    useOpenChats("user-tabs").open("agent-3");
    const tabs = tabsFor("agent-2");
    await flushPromises();

    expect(tabs.findAll("[data-chat-tab]").map((tab) => tab.attributes("data-chat-tab"))).toEqual([
      "agent-3",
      "agent-2",
    ]);
    expect(tabs.get('[data-chat-tab="agent-2"]').attributes("aria-selected")).toBe("true");
    expect(tabs.get('[data-chat-tab="agent-2"]').text()).toContain("Agent 2 · main");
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

  it("switches to another chat by its tab and with the arrow keys, reading only that chat", async () => {
    useOpenChats("user-tabs").open("agent-3");
    const tabs = tabsFor("agent-2");

    await tabs.get('[data-chat-tab="agent-3"]').trigger("click");
    await tabs.get('[data-chat-tab="agent-2"]').trigger("keydown", { key: "ArrowRight" });

    expect(visited).toEqual(["agent-3", "agent-3"]);
    // Only the chat window and the bar are read again, never the whole page.
    expect(reloaded[0]).toEqual(["window_chat_conversation", "page"]);
  });

  it("chooses a chat in the bar without reloading a hidden window", async () => {
    chatIsShown = false;
    useOpenChats("user-tabs").open("agent-3");
    const tabs = tabsFor("agent-2");

    await tabs.get('[data-chat-tab="agent-3"]').trigger("click");

    expect(reloaded).toEqual([["page"]]);
  });

  it("closes only the tab, offers Undo, and Undo brings it back", async () => {
    useOpenChats("user-tabs").open("agent-3");
    const tabs = tabsFor("agent-2");

    await tabs.get('[data-close-tab="agent-3"]').trigger("click");
    expect(tabs.find('[data-chat-tab="agent-3"]').exists()).toBe(false);
    expect(tabs.text()).toContain("it keeps working");

    tabs.findComponent({ name: "Toast" }).vm.$emit("undo");
    await flushPromises();
    expect(tabs.find('[data-chat-tab="agent-3"]').exists()).toBe(true);
  });

  it("opens the New chat dialog without making anything, and shows no shortcut mark after the label", async () => {
    const tabs = tabsFor("agent-2");
    const button = tabs.get("[data-new-chat-tab]");
    expect(button.text()).not.toContain("⌥N");
    expect(button.attributes("title")).toBe("New chat · ⌥N");

    await button.trigger("click");
    await flushPromises();

    expect(created).toHaveLength(0);
    expect(tabs.findComponent({ name: "NewChatDialog" }).exists()).toBe(true);
    expect(button.attributes("aria-expanded")).toBe("true");
  });

  it("opens the New chat dialog when the chat list's New chat asks the bar, making nothing", async () => {
    const tabs = tabsFor("agent-2");

    requestNewChat();
    await flushPromises();

    expect(created).toHaveLength(0);
    expect(tabs.findComponent({ name: "NewChatDialog" }).exists()).toBe(true);
  });

  it("opens New chat once when Back to New chat on Accounts asked for it, and leaves the address clean", async () => {
    window.history.replaceState(null, "", "/?newChat=1");

    const tabs = tabsFor("agent-2");
    await flushPromises();

    expect(tabs.findComponent({ name: "NewChatDialog" }).exists()).toBe(true);
    expect(window.location.search).toBe("");
  });

  it("opens the started chat's tab once the dialog has started it", async () => {
    const tabs = tabsFor("agent-2");
    await tabs.get("[data-new-chat-tab]").trigger("click");
    await flushPromises();

    tabs.findComponent({ name: "NewChatDialog" }).vm.$emit("started", "agent-4");
    await flushPromises();

    expect(useOpenChats("user-tabs").chats.agentIds).toContain("agent-4");
    expect(visited).toEqual(["agent-4"]);
    expect(tabs.findComponent({ name: "NewChatDialog" }).exists()).toBe(false);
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
    requestChatList("agent-2");
    await flushPromises();
    expect(find.attributes("aria-expanded")).toBe("true");
  });

  it("opens New chat from the bottom of the chat list", async () => {
    const tabs = tabsFor("agent-2");

    await tabs.get("[data-chat-list-trigger]").trigger("click");
    await flushPromises();
    await tabs.get("[data-new-chat]").trigger("click");
    await flushPromises();

    expect(tabs.findComponent({ name: "NewChatDialog" }).exists()).toBe(true);
  });

  it("picks two chats side by side from the one layout icon, underlining the tabs that have a column", async () => {
    useOpenChats("user-tabs").open("agent-3");
    const tabs = tabsFor("agent-2", ["agent-2", "agent-3"]);

    expect(tabs.find('[data-segment="side"]').exists()).toBe(false);
    await tabs.get("[data-chat-layout]").trigger("click");
    await tabs.get('[data-chat-layout-choice="2"]').trigger("click");

    expect(useOpenChats("user-tabs").chats.columns).toBe(2);
    expect(useOpenChats("user-tabs").besideOf("agent-2")).toEqual(["agent-3"]);
    expect(tabs.get('[data-chat-tab="agent-3"]').classes()).toContain("underline");
  });
});
