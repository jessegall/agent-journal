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
        contextMenu: "record/agent:a1",
        settings: [
            {
                title: "Model",
                choices: [{ label: "sonnet", action: modelAction, isCurrent: true }],
            },
        ],
    },
    menuLabel: "Agent menu",
    openAgentLabel: "Open the agent",
    workingLabel: "Working",
    thinkingLabel: "Thinking",
    stop: { url: "/actions/StopDriverRunCommand/r1", label: "Stop", isRequested: false },
    waitingLabel: "Waiting",
    stoppingLabel: "Stopping",
    isOffline: false,
    waitingFor: null,
};

const panels = [
    { key: "activity", label: "Activity", icon: "activity" as const, href: "/chats/c1/activity" },
    { key: "terminal", label: "Terminal", icon: "term" as const, href: "/chats/c1/terminal" },
];

it("shows what the agent is doing and opens its menu with its page and the panels of the page", async () => {
    const page = mount(hosted(ChatAgentBar), { props: { bar, panels }, attachTo: document.body });
    const view = page.findComponent(ChatAgentBar);

    expect(view.get("[data-running-command]").text()).toBe("Working");

    await view.get("[data-agent-menu-trigger]").trigger("click");
    expect(document.querySelector("[data-agent-open]")?.getAttribute("href")).toBe("/agents/a1");

    expect(document.querySelector("[data-agent-setting='model']")?.textContent).toContain("sonnet");

    const items = [...document.querySelectorAll("[data-agent-panel]")];
    expect(items.map((item) => item.textContent?.trim())).toEqual(["Activity", "Terminal"]);
    (document.querySelector("[data-agent-panel='terminal']") as HTMLButtonElement).click();
    expect(view.emitted("panel")).toEqual([["terminal"]]);
    page.unmount();
});

it("lists no panels where the page opens none beside the chat", async () => {
    const view = mount(hosted(ChatAgentBar), { props: { bar, panels: [] }, attachTo: document.body });
    await view.get("[data-agent-menu-trigger]").trigger("click");

    expect(document.querySelector("[data-agent-open]")).not.toBeNull();
    expect(document.querySelector("[data-agent-panels]")).toBeNull();
    view.unmount();
});

it("says in one quiet colour that the turn stops, with no command and nothing to click", () => {
    const started = { key: "seg_1", actorId: bar.agent.actorId, title: "npm", subject: "test" };
    const stopping = { ...bar, stop: { ...bar.stop, isRequested: true } };
    const view = mount(hosted(ChatAgentBar), { props: { bar: stopping, panels, activity: [started] } });

    expect(view.get("[data-running-command]").text()).toBe("Stopping");
    expect(view.get("[data-running-command]").findAll("button")).toHaveLength(0);
    view.unmount();
});

it("hollows the dot of an agent that is offline", () => {
    const away = { ...bar, isWorking: false, stop: null, restingLabel: "Offline", isOffline: true };
    const view = mount(hosted(ChatAgentBar), { props: { bar: away, panels } });

    expect(view.get("[data-chat-state]").text()).toBe("Offline");
    expect(view.get("[data-chat-state] span").classes()).toContain("bg-transparent");
    view.unmount();
});

it("rolls each command the agent starts into place, title and subject apart, then shows thinking", async () => {
    vi.useFakeTimers();
    const view = mount(hosted(ChatAgentBar), { props: { bar, panels }, attachTo: document.body });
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
    const view = mount(hosted(ChatAgentBar), { props: { bar: waitingBar, panels } });

    expect(view.get("[data-chat-state]").text()).toBe("Waiting");
    expect(view.get("[data-chat-waiting-for]").text()).toBe("the test suite");
    view.unmount();
});

it("shows what a turn already runs when the page opens, and thinking when a turn runs nothing for five seconds", async () => {
    vi.useFakeTimers();
    const earlier = { key: "seg_1", actorId: bar.agent.actorId, title: "ls", subject: null };
    const latest = { key: "tool_2", actorId: bar.agent.actorId, title: "Read", subject: "app/Agent.php" };
    const opened = mount(hosted(ChatAgentBar), { props: { bar, panels, activity: [earlier, latest] } });
    const quiet = mount(hosted(ChatAgentBar), { props: { bar, panels } });

    expect(opened.get("[data-chat-activity-title]").text()).toBe("Read");

    await vi.advanceTimersByTimeAsync(5000);
    expect(quiet.get("[data-running-command]").text()).toBe("Thinking");
    opened.unmount();
    quiet.unmount();
    vi.useRealTimers();
});

it("leaves the last command once the turn ends, for what the agent waits for or its rest", async () => {
    const started = { key: "seg_1", actorId: bar.agent.actorId, title: "npm", subject: "test" };
    const view = mount(hosted(ChatAgentBar), { props: { bar, panels, activity: [started] } });

    await view.setProps({ bar: { ...bar, isWorking: false, stop: null, waitingFor: "the test suite" } });
    expect(view.get("[data-running-command]").text()).toContain("the test suite");
    expect(view.find("[data-chat-activity-title]").exists()).toBe(false);

    await view.setProps({ bar: { ...bar, isWorking: false, stop: null } });
    expect(view.get("[data-running-command]").text()).toBe("Idle");
    view.unmount();
});
