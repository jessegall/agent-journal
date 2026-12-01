// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ url: "/", props: { drivers: [], viewer: { id: "user-row" } } }),
    router: { on: () => () => undefined, reload: () => undefined },
}));
vi.mock("./AgentSessionActions.vue", () => ({ default: { template: "<div data-session-actions />" } }));
vi.mock("./RunningCommand.vue", () => ({ default: { template: "<p data-running-strip>thinking</p>" } }));

const { default: AgentRow } = await import("./AgentRow.vue");

function agentWith(facts: Partial<AgentOptionData> = {}): AgentOptionData {
    return {
        id: "agent-1",
        name: "Agent 1",
        inboxId: "inbox-1",
        isRetired: false,
        sessionId: "session-1",
        sessionGeneration: 1,
        sessionDriver: "claude-code",
        avatarDriver: "claude-code",
        sessionModel: "opus",
        sessionEffort: "high",
        hasTerminal: false,
        waitsOnYou: false,
        workspace: null,
        projectAccess: [],
        unreadCount: 0,
        lastActiveAt: null,
        status: { sessionState: "working", label: "Working", actions: [] },
        ...facts,
    } as unknown as AgentOptionData;
}

function rowOf(agent: AgentOptionData) {
    return mount(AgentRow, { props: { agent, inboxId: "chat-1", seed: null } });
}

describe("AgentRow", () => {
    it("names the agent above the composer: what it does on the left, its name, model and effort on the right, and no state on the name", () => {
        const row = rowOf(agentWith());
        const chip = row.get('[data-agent-chip="agent-1"]');

        expect(row.find("[data-running-strip]").exists()).toBe(true);
        expect(row.find("[data-agent-pulse]").exists()).toBe(false);
        expect(chip.text()).toContain("Agent 1");
        expect(chip.text()).not.toContain("Working");
        expect(row.get("[data-agent-settings]").text()).toBe("opus · high");
    });

    it("shows only the agent's menu above an empty chat's composer: no status and no session actions", () => {
        const row = mount(AgentRow, {
            props: { agent: agentWith(), inboxId: "inbox-1", seed: null, isMenuOnly: true },
        });

        expect(row.find("[data-running-strip]").exists()).toBe(false);
        expect(row.find('[data-agent-chip="agent-1"]').exists()).toBe(true);
    });

    it("shows no settings for an agent with no session", () => {
        const row = rowOf(agentWith({ name: "Reviewer", sessionModel: null, sessionEffort: null }));

        expect(row.get('[data-agent-chip="agent-1"]').text()).toContain("Reviewer");
        expect(row.find("[data-agent-settings]").exists()).toBe(false);
    });

    it("shows a pending project change below the agent controls", () => {
        const change = "Journal becomes read only once its session ends.";
        const row = rowOf(agentWith({ waitingProjectLine: change }));

        expect(row.get("[data-agent-project-change]").text()).toBe(change);
        expect(row.get("[data-agent-chip]").find("[data-agent-project-change]").exists()).toBe(false);
    });

    it("keeps the previous driver's mark when the session ends", () => {
        const row = rowOf(agentWith({ sessionId: null, sessionDriver: null, avatarDriver: "codex" }));

        expect(row.get("[data-agent-chip]").get('[role="img"]').attributes("title")).toBe("codex");
    });

    it("opens the agent's own menu from its name, and no chat list", async () => {
        const row = rowOf(agentWith());

        await row.get("[data-agent-menu-trigger]").trigger("click");
        await flushPromises();

        expect(row.get("[data-agent-menu-trigger]").attributes("aria-expanded")).toBe("true");
        expect(row.find("[data-agent-menu]").exists()).toBe(true);
        expect(row.find("[data-chat-list-trigger]").exists()).toBe(false);
    });

    it("shows a model chosen in the menu at once, until the session runs at it or a new session starts", async () => {
        const row = rowOf(agentWith());

        row.findComponent({ name: "AgentMenu" }).vm.$emit("chose", "model", "sonnet");
        await row.vm.$nextTick();
        expect(row.get("[data-agent-settings]").text()).toBe("sonnet · high");

        await row.setProps({ agent: agentWith({ sessionId: "session-2", sessionModel: "opus" }) });
        expect(row.get("[data-agent-settings]").text()).toBe("opus · high");
    });
});
