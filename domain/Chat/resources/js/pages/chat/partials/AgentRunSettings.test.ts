// @vitest-environment happy-dom
import { type VueWrapper, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

type Outcome = { onAccepted: () => void };
const posts: Array<{ url: string; body: Record<string, unknown>; outcome: Outcome }> = [];

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({
        props: {
            viewer: { id: "owner" },
            drivers: [
                { family: "claude-code", label: "Claude Code", models: ["opus", "sonnet"], efforts: ["low", "high"] },
            ],
        },
    }),
}));
vi.mock("@library/keyedPost", () => ({
    keyedPost: (url: string, body: Record<string, unknown>, _key: string, outcome: Outcome) =>
        posts.push({ url, body, outcome }),
}));
vi.mock("@library/sessionStarts", () => ({
    changeAgentModel: { url: (agent: string) => `/agents/${agent}/model` },
    changeAgentEffort: { url: (agent: string) => `/agents/${agent}/effort` },
}));

const { default: AgentRunSettings } = await import("./AgentRunSettings.vue");

function settingsOf(working: boolean) {
    return mount(AgentRunSettings, {
        props: {
            agent: chatAgent("agent-2", "Agent 2", {
                sessionId: "session-1",
                sessionDriver: "claude-code",
                sessionModel: "opus",
                sessionEffort: "low",
                status: working ? chatAgentStatus("working", "Working") : chatAgentStatus("idle", "Idle"),
            }),
        },
    });
}

// The options of one setting's list: the list its button controls.
function optionsOf(settings: VueWrapper, setting: "model" | "effort") {
    const list = settings.get(`button[data-agent-${setting}]`).attributes("aria-controls");

    return settings.findAll(`#${list} [role="option"]`);
}

async function choose(settings: VueWrapper, setting: "model" | "effort", label: string): Promise<void> {
    await settings.get(`button[data-agent-${setting}]`).trigger("click");
    await optionsOf(settings, setting)
        .find((option) => option.text() === label)!
        .trigger("click");
}

async function offered(settings: VueWrapper, setting: "model" | "effort"): Promise<string[]> {
    await settings.get(`button[data-agent-${setting}]`).trigger("click");

    return optionsOf(settings, setting).map((option) => option.text());
}

describe("the agent's Model and Effort", () => {
    it("offers only the driver's models and efforts and says a change applies from the next session", async () => {
        posts.length = 0;
        const settings = settingsOf(false);

        expect(await offered(settings, "model")).toEqual(["opus", "sonnet"]);
        await choose(settings, "model", "sonnet");
        posts[0].outcome.onAccepted();
        await settings.vm.$nextTick();

        expect(posts[0].url).toBe("/agents/agent-2/model");
        expect(posts[0].body).toMatchObject({ sessionId: "session-1", model: "sonnet" });
        expect(settings.get("[data-agent-run-change]").text()).toBe("You changed Agent 2 to sonnet");
    });

    it("says a change applies from the next turn while the agent works", async () => {
        posts.length = 0;
        const settings = settingsOf(true);

        await choose(settings, "effort", "high");
        posts[0].outcome.onAccepted();
        await settings.vm.$nextTick();

        expect(settings.get("[data-agent-run-change]").text()).toBe("You changed Agent 2 to high effort");
    });
});
