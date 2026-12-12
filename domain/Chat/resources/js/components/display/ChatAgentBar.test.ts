// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { nextTick } from "vue";
import { expect, it, vi } from "vitest";

const post = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { post },
}));

const { default: ChatAgentBar } = await import("./ChatAgentBar.vue");

const bar = {
    isWorking: true,
    restingLabel: "Idle",
    agent: {
        actorId: "01JACTORAAAAAAAAAAAAAAAAAA",
        name: "Ada",
        mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
        line: "Claude · sonnet",
        href: "/agents/a1",
        settings: [
            {
                title: "Model",
                choices: [{ label: "sonnet", url: "/actions/UpdateAgentCommand/a1?model=sonnet", isCurrent: true }],
            },
        ],
    },
    menuLabel: "Agent menu",
    openAgentLabel: "Open the agent",
    activityLabel: "Recent activity",
    terminalLabel: "Terminal",
    workingLabel: "working",
    thinkingLabel: "thinking",
    stop: {
        url: "/actions/StopDriverRunCommand/r1",
        label: "Stop",
        title: "Stop the agent?",
        text: "The agent stops at its next step.",
        confirmLabel: "Stop",
        cancelLabel: "Keep working",
    },
    waitingLabel: "waiting",
    waitingFor: null,
};

it("shows what the agent is doing and opens its menu with its page and recent activity", async () => {
    const view = mount(ChatAgentBar, { props: { bar }, attachTo: document.body });

    expect(view.get("[data-running-command]").text()).toBe("working");

    await view.get("[data-agent-menu-trigger]").trigger("click");
    expect(document.querySelector("[data-agent-open]")?.getAttribute("href")).toBe("/agents/a1");

    expect(document.querySelector("[data-agent-setting='model']")?.textContent).toContain("sonnet");

    (document.querySelector("[data-agent-activity]") as HTMLButtonElement).click();
    expect(view.emitted("activity")).toHaveLength(1);

    await view.get("[data-agent-menu-trigger]").trigger("click");
    (document.querySelector("[data-agent-terminal]") as HTMLButtonElement).click();
    expect(view.emitted("terminal")).toHaveLength(1);
    view.unmount();
});

it("stops the working agent once the question is confirmed", async () => {
    const view = mount(ChatAgentBar, { props: { bar }, attachTo: document.body });

    await view.get("[data-chat-stop]").trigger("click");
    expect(post).not.toHaveBeenCalled();

    (document.querySelector("[data-chat-stop-confirm]") as HTMLButtonElement).click();

    expect(post).toHaveBeenCalledWith(
        "/actions/StopDriverRunCommand/r1",
        {},
        { preserveScroll: true, preserveState: true },
    );
    view.unmount();
});

it("rolls each command the agent starts into place, program and arguments apart, then shows thinking", async () => {
    vi.useFakeTimers();
    const view = mount(ChatAgentBar, { props: { bar }, attachTo: document.body });
    const started = { key: "seg_1", actorId: bar.agent.actorId, program: "npm", arguments: "test --watch" };

    await view.setProps({ activity: [started] });
    await nextTick();
    expect(view.get("[data-chat-activity-program]").text()).toBe("npm");
    expect(view.get("[data-chat-activity-arguments]").text()).toBe("test --watch");

    expect(view.get("[data-chat-turn]").text()).toBe("working");

    await vi.advanceTimersByTimeAsync(5600);
    expect(view.get("[data-running-command]").text()).toBe("thinking");

    await view.setProps({ activity: [started, { ...started, key: "seg_2", actorId: "01JOTHERAAAAAAAAAAAAAAAAAA" }] });
    expect(view.get("[data-running-command]").text()).toBe("thinking");
    view.unmount();
    vi.useRealTimers();
});

it("shows that the agent waits and, smaller, what it waits for", () => {
    const waitingBar = { ...bar, isWorking: false, stop: null, waitingFor: "the test suite" };
    const view = mount(ChatAgentBar, { props: { bar: waitingBar } });

    expect(view.get("[data-chat-waiting]").text()).toContain("waiting");
    expect(view.get("[data-chat-waiting-for]").text()).toBe("the test suite");
    view.unmount();
});

it("shows what a turn already runs when the page opens, and thinking when a turn runs nothing for five seconds", async () => {
    vi.useFakeTimers();
    const earlier = { key: "seg_1", actorId: bar.agent.actorId, program: "ls", arguments: null };
    const latest = { key: "tool_2", actorId: bar.agent.actorId, program: "Read", arguments: "app/Agent.php" };
    const opened = mount(ChatAgentBar, { props: { bar, activity: [earlier, latest] } });
    const quiet = mount(ChatAgentBar, { props: { bar } });

    expect(opened.get("[data-chat-activity-program]").text()).toBe("Read");

    await vi.advanceTimersByTimeAsync(5000);
    expect(quiet.get("[data-running-command]").text()).toBe("thinking");
    opened.unmount();
    quiet.unmount();
    vi.useRealTimers();
});

it("leaves the last command once the turn ends, for what the agent waits for or its rest", async () => {
    const started = { key: "seg_1", actorId: bar.agent.actorId, program: "npm", arguments: "test" };
    const view = mount(ChatAgentBar, { props: { bar, activity: [started] } });

    await view.setProps({ bar: { ...bar, isWorking: false, stop: null, waitingFor: "the test suite" } });
    expect(view.get("[data-running-command]").text()).toContain("the test suite");
    expect(view.find("[data-chat-activity-program]").exists()).toBe(false);

    await view.setProps({ bar: { ...bar, isWorking: false, stop: null } });
    expect(view.get("[data-running-command]").text()).toBe("Idle");
    view.unmount();
});
