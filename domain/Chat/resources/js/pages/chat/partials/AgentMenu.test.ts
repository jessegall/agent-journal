// @vitest-environment happy-dom
import { type VueWrapper, flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

type Outcome = { onAccepted: () => void; onRefused: (reason: string | null) => void; onFinish: () => void };
const posts: Array<{ url: string; body: Record<string, unknown>; outcome: Outcome }> = [];

vi.mock("@inertiajs/vue3", () => ({
  usePage: () => ({
    url: "/",
    props: {
      viewer: { id: "owner" },
      drivers: [{ family: "claude-code", label: "Claude Code", models: ["opus", "sonnet"], efforts: ["low", "high"] }],
    },
  }),
  router: { reload: () => undefined },
}));
vi.mock("@library/keyedPost", () => ({
  keyedPost: (url: string, body: Record<string, unknown>, _key: string, outcome: Outcome) =>
    posts.push({ url, body, outcome }),
}));
vi.mock("@library/sessionStarts", () => ({
  changeAgentModel: { url: (agent: string) => `/agents/${agent}/model` },
  changeAgentEffort: { url: (agent: string) => `/agents/${agent}/effort` },
  stopSession: { url: (agent: string) => `/agents/${agent}/stop` },
}));

const { default: AgentMenu } = await import("./AgentMenu.vue");

const STOP = { type: "stop", label: "End session" } as const;

function agentWith(facts: Partial<AgentOptionData> = {}): AgentOptionData {
  return chatAgent("agent-1", "Agent 1", {
    isMain: true,
    sessionId: "session-1",
    sessionDriver: "claude-code",
    sessionDriverLabel: "Claude Code",
    sessionModel: "opus",
    sessionEffort: "low",
    status: { ...chatAgentStatus("idle", "Idle"), actions: [STOP] },
    ...facts,
  });
}

async function openMenu(agent: AgentOptionData = agentWith()): Promise<VueWrapper> {
  const menu = mount(AgentMenu, {
    props: { agent },
    slots: { trigger: "<span>Agent 1</span>" },
    attachTo: document.body,
  });
  await menu.get("[data-agent-menu-trigger]").trigger("click");
  await flushPromises();

  return menu;
}

describe("AgentMenu", () => {
  beforeEach(() => {
    posts.length = 0;
    document.body.innerHTML = "";
  });

  it("holds only the agent: its header, Model, Effort, Switch driver and End session, with no chat list", async () => {
    const menu = await openMenu();

    expect(menu.get("[data-agent-menu]").text()).toContain("Agent 1 · main");
    expect(menu.get("[data-agent-driver-line]").text()).toBe("Claude Code · opus");
    expect(menu.find("[data-agent-model]").exists()).toBe(true);
    expect(menu.find("[data-agent-effort]").exists()).toBe(true);
    expect(menu.get("[data-switch-driver]").text()).toContain("Another program or account");
    expect(menu.get("[data-end-session]").text()).toBe("End session");
    expect(menu.find('input[role="combobox"]').exists()).toBe(false);
    expect(menu.find("[data-new-chat]").exists()).toBe(false);
  });

  it("puts the focus on Model, moves with the arrows, and gives it back to the name on Escape", async () => {
    const menu = await openMenu();
    const model = menu.get("button[data-agent-model]").element;

    expect(document.activeElement).toBe(model);
    await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
    expect(document.activeElement).toBe(menu.get("button[data-agent-effort]").element);

    await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
    expect(document.activeElement).toBe(menu.get("[data-switch-driver]").element);

    await menu.get("[data-switch-driver]").trigger("keydown", { key: "Escape" });
    await flushPromises();
    expect(document.activeElement).toBe(menu.get("[data-agent-menu-trigger]").element);
  });

  it("sends one request for a changed model", async () => {
    const menu = await openMenu();

    await menu.get("button[data-agent-model]").trigger("click");
    const list = menu.get("button[data-agent-model]").attributes("aria-controls");
    await menu.findAll(`#${list} [role="option"]`).find((option) => option.text() === "sonnet")!.trigger("click");

    expect(posts.map((post) => post.url)).toEqual(["/agents/agent-1/model"]);
  });

  it("offers End session disabled while no session runs, and Switch driver asks the chat", async () => {
    const idle = await openMenu(agentWith({ sessionId: null, status: chatAgentStatus("idle", "Idle") }));

    expect(idle.get("[data-end-session]").attributes("disabled")).toBeDefined();
    await idle.get("[data-switch-driver]").trigger("click");
    expect(idle.emitted("switchDriver")).toHaveLength(1);
  });

  it("asks before ending: Cancel ends nothing, End session sends one end, and a refusal stays in the dialog", async () => {
    const menu = await openMenu();

    await menu.get("[data-end-session]").trigger("click");
    expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(true);
    await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("close");
    await flushPromises();
    expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(false);
    expect(posts).toHaveLength(0);

    await menu.get("[data-agent-menu-trigger]").trigger("click");
    await flushPromises();
    await menu.get("[data-end-session]").trigger("click");
    await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("confirm");
    expect(posts.map((post) => post.url)).toEqual(["/agents/agent-1/stop"]);

    posts[0].outcome.onRefused("The session already ended.");
    posts[0].outcome.onFinish();
    await flushPromises();
    expect(menu.findComponent({ name: "StopConfirmation" }).props("refusal")).toBe("The session already ended.");
  });
});
