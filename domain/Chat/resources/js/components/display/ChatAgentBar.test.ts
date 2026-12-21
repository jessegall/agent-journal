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
    isWorking: true,
    restingLabel: "Idle",
    agent: {
        actorId: "01JACTORAAAAAAAAAAAAAAAAAA",
        name: "Ada",
        mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
        line: "Claude · sonnet",
        href: "/agents/a1",
        contextMenu: { mark: "record/agent:a1" },
        settings: [
            {
                title: "Model",
                choices: [{ label: "sonnet", action: modelAction, isCurrent: true }],
            },
        ],
    },
    workingLabel: "Working",
    thinkingLabel: "Thinking",
    stop: { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false },
    waitingLabel: "Waiting",
    stoppingLabel: "Stopping",
    isOffline: false,
    waitingFor: null,
    startLine: null,
};

it("shows what the agent is doing, with no menu of its own", () => {
    const view = mount(hosted(ChatAgentBar), { props: { bar } });

    expect(view.get("[data-running-command]").text()).toBe("Working");
    expect(view.find("[data-agent-menu-trigger]").exists()).toBe(false);
    view.unmount();
});

it("says in one quiet colour that the turn stops, with no command and nothing to click", () => {
    const started = { key: "seg_1", actorId: bar.agent.actorId, title: "npm", subject: "test" };
    const stopping = { ...bar, stop: { ...bar.stop, isRequested: true } };
    const view = mount(hosted(ChatAgentBar), { props: { bar: stopping, activity: [started] } });

    expect(view.get("[data-running-command]").text()).toBe("Stopping");
    expect(view.get("[data-running-command]").findAll("button")).toHaveLength(0);
    view.unmount();
});

it("hollows the dot of an agent that is offline", () => {
    const away = { ...bar, isWorking: false, stop: null, restingLabel: "Offline", isOffline: true };
    const view = mount(hosted(ChatAgentBar), { props: { bar: away } });

    expect(view.get("[data-chat-state]").text()).toBe("Offline");
    expect(view.get("[data-chat-state] span").classes()).toContain("bg-transparent");
    view.unmount();
});

it("rolls each command the agent starts into place, title and subject apart, then shows thinking", async () => {
    vi.useFakeTimers();
    const view = mount(hosted(ChatAgentBar), { props: { bar }, attachTo: document.body });
    const started = { key: "seg_1", actorId: bar.agent.actorId, title: "npm", subject: "test --watch" };

    await view.setProps({ activity: [started] });
    await nextTick();
    expect(view.get("[data-chat-activity-title]").text()).toBe("npm");
    expect(view.get("[data-chat-activity-subject]").text()).toBe("test --watch");

    expect(view.get("[data-chat-state]").text()).toBe("Working");

    await vi.advanceTimersByTimeAsync(5600);
    expect(view.get("[data-running-command]").text()).toBe("Thinking");

    await view.setProps({ activity: [started, { ...started, key: "seg_2", actorId: "01JOTHERAAAAAAAAAAAAAAAAAA" }] });
    expect(view.get("[data-running-command]").text()).toBe("Thinking");
    view.unmount();
    vi.useRealTimers();
});

it("shows that the agent waits and, smaller, what it waits for", () => {
    const waitingBar = { ...bar, isWorking: false, stop: null, waitingFor: "the test suite" };
    const view = mount(hosted(ChatAgentBar), { props: { bar: waitingBar } });

    expect(view.get("[data-chat-state]").text()).toBe("Waiting");
    expect(view.get("[data-chat-agent-note]").text()).toBe("the test suite");
    view.unmount();
});

it("says what a start is at, and leaves it to the chat while that shows it", async () => {
    const resting = { ...bar, isWorking: false, stop: null, restingLabel: "Starting" };
    const starting = { ...resting, startLine: "Making its container" };
    const view = mount(hosted(ChatAgentBar), { props: { bar: starting } });

    expect(view.get("[data-chat-agent-note]").text()).toBe("Making its container");

    await view.setProps({ isStartInSight: true });
    expect(view.find("[data-chat-agent-note]").exists()).toBe(false);
    view.unmount();
});

it("shows what a turn already runs when the page opens, and thinking when a turn runs nothing for five seconds", async () => {
    vi.useFakeTimers();
    const earlier = { key: "seg_1", actorId: bar.agent.actorId, title: "ls", subject: null };
    const latest = { key: "tool_2", actorId: bar.agent.actorId, title: "Read", subject: "app/Agent.php" };
    const opened = mount(hosted(ChatAgentBar), { props: { bar, activity: [earlier, latest] } });
    const quiet = mount(hosted(ChatAgentBar), { props: { bar } });

    expect(opened.get("[data-chat-activity-title]").text()).toBe("Read");

    await vi.advanceTimersByTimeAsync(5000);
    expect(quiet.get("[data-running-command]").text()).toBe("Thinking");
    opened.unmount();
    quiet.unmount();
    vi.useRealTimers();
});

it("leaves the last command once the turn ends, for what the agent waits for or its rest", async () => {
    const started = { key: "seg_1", actorId: bar.agent.actorId, title: "npm", subject: "test" };
    const view = mount(hosted(ChatAgentBar), { props: { bar, activity: [started] } });

    await view.setProps({ bar: { ...bar, isWorking: false, stop: null, waitingFor: "the test suite" } });
    expect(view.get("[data-running-command]").text()).toContain("the test suite");
    expect(view.find("[data-chat-activity-title]").exists()).toBe(false);

    await view.setProps({ bar: { ...bar, isWorking: false, stop: null } });
    expect(view.get("[data-running-command]").text()).toBe("Idle");
    view.unmount();
});
