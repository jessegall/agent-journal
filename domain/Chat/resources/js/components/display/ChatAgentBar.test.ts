// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props: { shell } }),
    useProp: () => ({ value: { value: null } }),
    router: { post: vi.fn(), reload: () => undefined, visit: () => undefined, on: () => () => undefined },
}));

const { default: ChatAgentBar } = await import("./ChatAgentBar.vue");
const { hosted } = await import("@shared/testing/pageActionHost");

const modelAction = {
    label: "sonnet",
    icon: null,
    href: "/actions/UpdateAgentCommand/a1?model=sonnet",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    method: "post" as const,
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    key: "/actions/UpdateAgentCommand/a1?model=sonnet",
};

const bar = {
    restingLabel: "Idle",
    agentActorId: "actor-1",
    workingLabel: "Working",
    thinkingLabel: "Thinking",
    waitingLabel: "Waiting",
    stoppingLabel: "Stopping",
    isOffline: false,
    waitingFor: null,
    isStarting: false,
    moment: null,
    startLine: null,
};

const stop = { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false };
const resting = { isWorking: false, isThinking: false, stop: null };
const usingTool = { isWorking: true, isThinking: false, stop };
const thinking = { isWorking: true, isThinking: true, stop };

it("shows what the agent is doing, with no menu of its own", () => {
    const view = mount(hosted(ChatAgentBar), { props: { bar, turn: usingTool } });

    expect(view.get("[data-running-command]").text()).toBe("Working");
    expect(view.find("[data-agent-menu-trigger]").exists()).toBe(false);
    view.unmount();
});

it("says in one quiet colour that the turn stops, with no command and nothing to click", () => {
    const started = { key: "seg_1", actorId: bar.agentActorId, title: "npm", subject: "test" };
    const stopping = { ...usingTool, stop: { ...stop, isRequested: true } };
    const view = mount(hosted(ChatAgentBar), { props: { bar, turn: stopping, activity: [started] } });

    expect(view.get("[data-running-command]").text()).toBe("Stopping");
    expect(view.get("[data-running-command]").findAll("button")).toHaveLength(0);
    view.unmount();
});

it("says that its agent is offline", () => {
    const away = { ...bar, restingLabel: "Offline", isOffline: true };
    const view = mount(hosted(ChatAgentBar), { props: { bar: away, turn: resting } });

    expect(view.get("[data-chat-state]").text()).toBe("Offline");
    view.unmount();
});

it("rolls each command the agent starts into place, title and subject apart, and never says it thinks meanwhile", async () => {
    vi.useFakeTimers();
    const view = mount(hosted(ChatAgentBar), { props: { bar, turn: thinking }, attachTo: document.body });
    const started = { key: "seg_1", actorId: bar.agentActorId, title: "npm", subject: "test --watch" };

    await view.setProps({ activity: [started], turn: usingTool });
    await nextTick();
    expect(view.get("[data-chat-activity-title]").text()).toBe("npm");
    expect(view.get("[data-chat-activity-subject]").text()).toBe("test --watch");

    await vi.advanceTimersByTimeAsync(600_000);
    expect(view.get("[data-chat-state]").text()).toBe("Working");
    expect(view.get("[data-chat-activity-title]").text()).toBe("npm");
    view.unmount();
    vi.useRealTimers();
});

it("says that the agent thinks once the server does, after the last command settled", async () => {
    vi.useFakeTimers();
    const started = { key: "seg_1", actorId: bar.agentActorId, title: "npm", subject: "test" };
    const view = mount(hosted(ChatAgentBar), { props: { bar, turn: usingTool, activity: [started] } });

    await view.setProps({ turn: thinking });
    expect(view.get("[data-chat-state]").text()).toBe("Working");

    await vi.advanceTimersByTimeAsync(1600);
    expect(view.get("[data-running-command]").text()).toBe("Thinking");

    await view.setProps({ activity: [started, { ...started, key: "seg_2", actorId: "01JOTHERAAAAAAAAAAAAAAAAAA" }] });
    expect(view.get("[data-running-command]").text()).toBe("Thinking");

    await view.setProps({ turn: usingTool });
    expect(view.get("[data-chat-state]").text()).toBe("Working");
    view.unmount();
    vi.useRealTimers();
});

it("shows that the agent waits and, smaller, what it waits for", () => {
    const waitingBar = { ...bar, waitingFor: "the test suite" };
    const view = mount(hosted(ChatAgentBar), { props: { bar: waitingBar, turn: resting } });

    expect(view.get("[data-chat-state]").text()).toBe("Waiting");
    expect(view.get("[data-chat-agent-note]").text()).toBe("the test suite");
    view.unmount();
});

it("says what a start is at, and leaves it to the chat while that shows it", async () => {
    const starting = { ...bar, restingLabel: "Starting", isStarting: true, startLine: "Making its container" };
    const view = mount(hosted(ChatAgentBar), { props: { bar: starting, turn: { ...resting, stop } } });

    expect(view.get("[data-chat-agent-note]").text()).toBe("Making its container");

    await view.setProps({ isStartInSight: true });
    expect(view.find("[data-chat-agent-note]").exists()).toBe(false);
    view.unmount();
});

it("shows the words of a start as the server gives them, also when they are those of its state", () => {
    const starting = { ...bar, restingLabel: "Starting", isStarting: true, startLine: "Starting" };
    const view = mount(hosted(ChatAgentBar), { props: { bar: starting, turn: resting } });

    expect(view.get("[data-chat-agent-note]").text()).toBe("Starting");
    view.unmount();
});

it("shows what a turn already runs when the page opens", () => {
    const earlier = { key: "seg_1", actorId: bar.agentActorId, title: "ls", subject: null };
    const latest = { key: "tool_2", actorId: bar.agentActorId, title: "Read", subject: "app/Agent.php" };
    const opened = mount(hosted(ChatAgentBar), { props: { bar, turn: usingTool, activity: [earlier, latest] } });

    expect(opened.get("[data-chat-activity-title]").text()).toBe("Read");
    opened.unmount();
});

it("shows nothing of the turn before when a page that opened at rest sees a new turn begin", async () => {
    const before = { key: "tool_1", actorId: bar.agentActorId, title: "Write", subject: null };
    const next = { key: "tool_2", actorId: bar.agentActorId, title: "Read", subject: null };
    const view = mount(hosted(ChatAgentBar), { props: { bar, turn: resting, activity: [before] } });

    await view.setProps({ turn: usingTool });
    expect(view.get("[data-running-command]").text()).toBe("Working");

    await view.setProps({ activity: [before, next] });
    expect(view.get("[data-chat-activity-title]").text()).toBe("Read");
    view.unmount();
});

it("leaves the last command once the turn ends, for what the agent waits for or its rest", async () => {
    const started = { key: "seg_1", actorId: bar.agentActorId, title: "npm", subject: "test" };
    const view = mount(hosted(ChatAgentBar), { props: { bar, turn: usingTool, activity: [started] } });

    await view.setProps({ bar: { ...bar, waitingFor: "the test suite" }, turn: resting });
    expect(view.get("[data-running-command]").text()).toContain("the test suite");
    expect(view.find("[data-chat-activity-title]").exists()).toBe(false);

    await view.setProps({ bar });
    expect(view.get("[data-running-command]").text()).toBe("Idle");
    view.unmount();
});
