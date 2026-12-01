// @vitest-environment happy-dom
import { type VueWrapper, flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

type VisitOptions = { onError: (errors: Record<string, string>) => void; onFinish: () => void };
const visits: Array<{ url: string; options: VisitOptions }> = [];

vi.mock("@inertiajs/vue3", async () => ({
    usePage: () => ({
        url: "/",
        props: {
            viewer: { id: "owner", type: "owner" },
            drivers: [],
        },
    }),
    router: {
        reload: () => undefined,
        on: () => () => undefined,
        visit: (route: { url: string }, options: VisitOptions) => visits.push({ url: route.url, options }),
    },
}));
vi.mock("@library/loaders", () => ({
    load: async () => ({ status: "ok", value: { calls: [] } }),
    LoaderCancelled: class extends Error {},
    webAgentToolCalls: { key: "web.agent-tool-calls", prop: "load_web_agent_tool_calls" },
    webAgentToolCall: { key: "web.agent-tool-call", prop: "load_web_agent_tool_call" },
}));
vi.mock("@library/sessionStarts", () => ({
    stopAgent: (agent: string) => ({ url: `/agents/${agent}/stop` }),
}));

const { default: AgentMenu } = await import("./AgentMenu.vue");

const STOP = { type: "stop", label: "End session" } as const;

function agentWith(facts: Partial<AgentOptionData> = {}): AgentOptionData {
    return chatAgent("agent-1", "Agent 1", {
        inboxId: "inbox-1",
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
        visits.length = 0;
        document.body.innerHTML = "";
    });

    it("holds only the agent: its header, Switch driver, Open log and End session, with no chat list", async () => {
        const menu = await openMenu();

        expect(menu.get("[data-agent-menu]").text()).toContain("Agent 1");
        expect(menu.get("[data-agent-driver-line]").text()).toBe("Claude Code · opus");
        expect(menu.get("[data-switch-driver]").text()).toContain("Another driver or account");
        expect(menu.get("[data-open-tool-log]").text()).toContain("Open log");
        expect(menu.get("[data-end-session]").text()).toBe("End session");
        expect(menu.find('input[role="combobox"]').exists()).toBe(false);
        expect(menu.find("[data-new-chat]").exists()).toBe(false);
    });

    it("puts the focus on Switch driver, moves with the arrows, and gives it back to the name on Escape", async () => {
        const menu = await openMenu();

        expect(document.activeElement).toBe(menu.get("[data-switch-driver]").element);
        await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement).toBe(menu.get("[data-open-tool-log]").element);
        await menu.get("[data-agent-menu]").trigger("keydown", { key: "ArrowDown" });
        expect(document.activeElement).toBe(menu.get("[data-end-session]").element);

        await menu.get("[data-end-session]").trigger("keydown", { key: "Escape" });
        await flushPromises();
        expect(document.activeElement).toBe(menu.get("[data-agent-menu-trigger]").element);
    });

    it("offers End session disabled while no session runs, and Switch driver asks the chat", async () => {
        const idle = await openMenu(agentWith({ sessionId: null, status: chatAgentStatus("idle", "Idle") }));

        expect(idle.get("[data-end-session]").attributes("disabled")).toBeDefined();
        await idle.get("[data-switch-driver]").trigger("click");
        expect(idle.emitted("switchDriver")).toHaveLength(1);

        // The switch dialog takes the focus, so the closing menu leaves it there.
        await flushPromises();
        expect(document.activeElement).not.toBe(idle.get("[data-agent-menu-trigger]").element);
    });

    it("opens the agent's tool call log from Open log, and closing it gives the focus back to the name", async () => {
        const menu = await openMenu();

        await menu.get("[data-open-tool-log]").trigger("click");
        await flushPromises();
        const log = menu.findComponent({ name: "AgentToolLog" });
        expect([log.props("agentId"), log.props("agentName")]).toEqual(["agent-1", "Agent 1"]);

        await log.vm.$emit("close");
        await flushPromises();
        expect(menu.findComponent({ name: "AgentToolLog" }).exists()).toBe(false);
        expect(document.activeElement).toBe(menu.get("[data-agent-menu-trigger]").element);
    });

    it("asks before ending: Cancel ends nothing, End session sends one end, and a refusal stays in the dialog", async () => {
        const menu = await openMenu();

        await menu.get("[data-end-session]").trigger("click");
        expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(true);
        await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("close");
        await flushPromises();
        expect(menu.findComponent({ name: "StopConfirmation" }).exists()).toBe(false);
        expect(visits).toHaveLength(0);

        await menu.get("[data-agent-menu-trigger]").trigger("click");
        await flushPromises();
        await menu.get("[data-end-session]").trigger("click");
        await menu.findComponent({ name: "StopConfirmation" }).vm.$emit("confirm");
        expect(visits.map((visit) => visit.url)).toEqual(["/agents/agent-1/stop"]);

        visits[0].options.onError({ agent: "The session already ended." });
        visits[0].options.onFinish();
        await flushPromises();
        expect(menu.findComponent({ name: "StopConfirmation" }).props("refusal")).toBe("The session already ended.");
    });
});
