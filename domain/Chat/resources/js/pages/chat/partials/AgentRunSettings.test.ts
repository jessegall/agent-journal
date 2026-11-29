// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { chatAgent, chatAgentStatus } from "../../../testing/chatAgent";

type Outcome = { onAccepted: () => void };
const posts: Array<{ url: string; body: Record<string, unknown>; outcome: Outcome }> = [];

vi.mock("@inertiajs/vue3", () => ({
  usePage: () => ({
    props: {
      viewer: { id: "owner" },
      drivers: [{ family: "claude-code", label: "Claude Code", models: ["opus", "sonnet"], efforts: ["low", "high"] }],
    },
  }),
}));
vi.mock("@kit/keyedPost", () => ({
  keyedPost: (url: string, body: Record<string, unknown>, _key: string, outcome: Outcome) => posts.push({ url, body, outcome }),
}));
vi.mock("@kit/sessionStarts", () => ({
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
        ...(working ? { status: chatAgentStatus("working", "Working") } : {}),
      }),
    },
  });
}

describe("the agent's Model and Effort", () => {
  it("offers only the driver's models and efforts and says a change applies from the next session", async () => {
    posts.length = 0;
    const settings = settingsOf(false);

    expect(settings.findAll("[data-agent-model] option").map((option) => option.text())).toEqual(["opus", "sonnet"]);
    await settings.get("[data-agent-model]").setValue("sonnet");
    posts[0].outcome.onAccepted();
    await settings.vm.$nextTick();

    expect(posts[0].url).toBe("/agents/agent-2/model");
    expect(posts[0].body).toMatchObject({ sessionId: "session-1", model: "sonnet" });
    expect(settings.get("[data-agent-run-change]").text()).toBe("You changed Agent 2 to sonnet · from its next session");
  });

  it("says a change applies from the next turn while the agent works", async () => {
    posts.length = 0;
    const settings = settingsOf(true);

    await settings.get("[data-agent-effort]").setValue("high");
    posts[0].outcome.onAccepted();
    await settings.vm.$nextTick();

    expect(settings.get("[data-agent-run-change]").text()).toBe("You changed Agent 2 to high effort · from its next turn");
  });
});
