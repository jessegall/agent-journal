// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import type { AgentOptionData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
  usePage: () => ({ url: "/", props: { drivers: [], viewer: { id: "user-row" } } }),
  router: { reload: () => undefined },
}));
vi.mock("./AgentSessionActions.vue", () => ({ default: { template: "<div data-session-actions />" } }));
vi.mock("./RunningCommand.vue", () => ({ default: { template: "<p data-running-strip>thinking</p>" } }));

const { default: AgentRow } = await import("./AgentRow.vue");

function agentWith(facts: Partial<AgentOptionData> = {}): AgentOptionData {
  return {
    id: "agent-1",
    name: "Agent 1",
    isMain: true,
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
    expect(chip.text()).toContain("Agent 1 · main");
    expect(chip.text()).not.toContain("Working");
    expect(row.get("[data-agent-settings]").text()).toBe("opus · high");
  });

  it("names the project, machine and worktree the next session starts in, and No project without a workspace", () => {
    const worktree = rowOf(
      agentWith({
        workspace: { project: "agent-journal", projectId: "journal", sourceType: "installation", sourceId: "local", environment: "Main", machine: "MacBook Pro", mode: "worktree", branch: "journal/env/agent-1", grantCount: 1 },
      }),
    );
    const direct = rowOf(
      agentWith({ workspace: { project: "Shop", projectId: "shop", sourceType: "binding", sourceId: "shop-binding", environment: "Main", machine: "Owner laptop", mode: "direct", branch: null, grantCount: 1 } }),
    );

    expect(worktree.get("[data-agent-workspace]").text()).toBe("agent-journal on MacBook Pro · Git worktree journal/env/agent-1");
    expect(direct.get("[data-agent-workspace]").text()).toBe("Shop on Owner laptop · the files directly");
    expect(rowOf(agentWith()).get("[data-agent-workspace]").text()).toBe("No project");
  });

  it("names a helper by its name alone and shows no settings for an agent with no session", () => {
    const row = rowOf(agentWith({ isMain: false, name: "Reviewer", sessionModel: null, sessionEffort: null }));

    expect(row.get('[data-agent-chip="agent-1"]').text()).toContain("Reviewer");
    expect(row.get('[data-agent-chip="agent-1"]').text()).not.toContain("· main");
    expect(row.find("[data-agent-settings]").exists()).toBe(false);
  });

  it("shows a contained session and the access its project grant holds", () => {
    const row = rowOf(agentWith({
      runsInContainer: true,
      workspace: { project: "Shop", projectId: "shop", sourceType: "binding", sourceId: "shop-binding", environment: "Main", machine: "Owner laptop", mode: "direct", branch: null, grantCount: 1 },
      projectAccess: [{ projectId: "shop", project: "Shop", desired: "writable", effective: "read_only", status: "pending", place: null, failureReason: null }],
    }));

    const workspace = row.get("[data-agent-workspace]").text();
    expect(workspace).toMatch(/\bin a container\b/);
    expect(workspace).toMatch(/\bread only\b/);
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
});
