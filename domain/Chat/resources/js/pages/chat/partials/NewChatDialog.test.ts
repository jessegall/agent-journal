// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";

type Outcome = {
  onAccepted: (flash: Record<string, unknown>) => void;
  onRefused: (reason: string | null) => void;
  onUncertain: () => void;
  onFinish: () => void;
};

const posts: Array<{ url: string; body: Record<string, unknown>; outcome: Outcome }> = [];
let signedIn = true;

vi.mock("@inertiajs/vue3", () => ({
  Link: { props: ["href"], template: '<a :href="href"><slot /></a>' },
  usePage: () => ({
    url: "/",
    get props() {
      return {
        viewer: { id: "user-dialog" },
        drivers: [
          { family: "claude-code", label: "Claude Code", models: ["sonnet", "opus"], efforts: ["low", "medium"], defaultEffort: "medium" },
        ],
        startAccounts: [
          {
            driver: "claude-code",
            defaultModel: "sonnet",
            preferredDriver: null,
            accounts: signedIn
              ? [{ id: "acc-1", label: "Work (Max)", isDefault: true, unavailableReason: null, unavailableSentence: null, expiresAt: null, signInRevision: 3 }]
              : [],
          },
        ],
      };
    },
  }),
}));
vi.mock("@kit/keyedPost", () => ({
  keyedPost: (url: string, body: Record<string, unknown>, _key: string, outcome: Outcome) => posts.push({ url, body, outcome }),
}));
vi.mock("@kit/sessionStarts", () => ({
  createMainAgent: { url: () => "/agents/main" },
  accountsPage: { url: () => "/accounts" },
}));
// The kit dialog draws its slots in place, so the test reads the form directly.
vi.mock("@kit/Dialog", () => ({
  default: defineComponent({
    props: ["open", "title"],
    emits: ["close"],
    setup: (props, { slots }) => () => (props.open ? h("div", { role: "dialog" }, [slots.default?.(), slots.footer?.()]) : null),
  }),
}));

const { default: NewChatDialog } = await import("./NewChatDialog.vue");

function dialog() {
  return mount(NewChatDialog, { props: { open: true, agentName: "Agent 4" } });
}

describe("the New chat dialog", () => {
  beforeEach(() => {
    posts.length = 0;
    signedIn = true;
    localStorage.clear();
  });

  afterEach(() => vi.clearAllMocks());

  it("preselects the signed-in driver, model and effort and makes nothing when it opens", async () => {
    const view = dialog();
    await flushPromises();

    expect(posts).toHaveLength(0);
    expect(view.text()).toContain("Claude Code · sonnet · medium effort");
    expect(view.text()).toContain("it becomes Agent 4");
  });

  it("starts the chat in one request with its title and first message, then reports the new agent", async () => {
    const view = dialog();
    await flushPromises();
    await view.get("[data-new-chat-title] input, input[data-new-chat-title]").setValue("Fix the queue");
    await view.get("[data-new-chat-message] textarea, textarea[data-new-chat-message]").setValue("Look at the worker.");
    expect(view.get("[data-new-chat-start]").text()).toBe("Start and send");

    await view.get("[data-new-chat-start]").trigger("click");
    posts[0].outcome.onAccepted({ createdAgentId: "agent-4" });
    posts[0].outcome.onFinish();

    expect(posts[0].body).toMatchObject({
      driver: "claude-code",
      model: "sonnet",
      effort: "medium",
      accountId: "acc-1",
      accountRevision: 3,
      title: "Fix the queue",
      firstMessage: "Look at the worker.",
    });
    expect(view.emitted("started")?.[0]).toEqual(["agent-4"]);
  });

  it("keeps every choice after a refusal, says nothing was made and offers Start again", async () => {
    const view = dialog();
    await flushPromises();
    await view.get("[data-new-chat-start]").trigger("click");

    posts[0].outcome.onRefused("The account reached its usage limit");
    posts[0].outcome.onFinish();
    await flushPromises();

    expect(view.get("[data-new-chat-refusal]").text()).toContain("Nothing was made.");
    expect(view.get("[data-new-chat-start]").text()).toBe("Start again");
    expect(view.emitted("started")).toBeUndefined();
  });

  it("closes on Cancel and makes nothing", async () => {
    const view = dialog();
    await flushPromises();

    await view.get("[data-new-chat-cancel]").trigger("click");

    expect(view.emitted("close")).toHaveLength(1);
    expect(posts).toHaveLength(0);
  });

  it("says no account is signed in and cannot start", async () => {
    signedIn = false;
    const view = dialog();
    await flushPromises();

    expect(view.find("[data-no-account]").exists()).toBe(true);
    expect(view.get("[data-new-chat-start]").attributes("disabled")).toBeDefined();
  });
});
