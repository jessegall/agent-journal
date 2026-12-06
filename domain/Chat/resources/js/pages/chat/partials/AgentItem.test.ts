// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";

vi.mock("./AgentsAtWorkButton.vue", () => ({ default: { template: "<div />" } }));
vi.mock("@inertiajs/vue3", async () => {
    const { standInForm, standInHttp } = await import("@shared/testing/inertiaForms");

    return {
        useForm: standInForm([]),
        useHttp: standInHttp(),
        usePage: () => ({ url: "/", props: { drivers: [], viewer: { id: "user-row" } } }),
        router: { on: () => () => undefined, reload: () => undefined },
    };
});
vi.mock("./AgentSessionActions.vue", () => ({ default: { template: "<div data-session-actions />" } }));
vi.mock("./RunningCommand.vue", () => ({ default: { template: "<p data-running-strip>thinking</p>" } }));

const { default: AgentItem } = await import("./AgentItem.vue");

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
        unreadCount: 0,
        lastActiveAt: null,
        status: { sessionStatus: "working", label: "Working", actions: [] },
        ...facts,
    } as unknown as AgentOptionData;
}

function rowOf(agent: AgentOptionData) {
    return mount(AgentItem, { props: { agent, inboxId: "chat-1", seed: undefined } });
}

describe("AgentItem", () => {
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
        const row = mount(AgentItem, {
            props: { agent: agentWith(), inboxId: "inbox-1", seed: undefined, isMenuOnly: true },
        });

        expect(row.find("[data-running-strip]").exists()).toBe(false);
        expect(row.find('[data-agent-chip="agent-1"]').exists()).toBe(true);
    });

    it("shows no settings for an agent with no session", () => {
        const row = rowOf(agentWith({ name: "Reviewer", sessionModel: null, sessionEffort: null }));

        expect(row.get('[data-agent-chip="agent-1"]').text()).toContain("Reviewer");
        expect(row.find("[data-agent-settings]").exists()).toBe(false);
    });

    it("marks the agent with its session's driver", () => {
        const row = rowOf(agentWith({ sessionId: "session-1", sessionDriver: "codex" }));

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
