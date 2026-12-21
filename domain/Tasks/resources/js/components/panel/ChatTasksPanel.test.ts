// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { CurrentTaskData } from "@generated/types/tasks";
import type { PanelItemData } from "@generated/types/core";

const props = { agentBar: { isWorking: true, isOffline: false } };

vi.mock("@inertiajs/vue3", () => ({
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    usePage: () => ({ props, url: "/chats/1/tasks" }),
}));

const { default: ChatTasksPanel } = await import("./ChatTasksPanel.vue");

const currentTask: CurrentTaskData = {
    key: "one",
    agentName: "Robin",
    number: 188,
    title: "Build the card",
    href: "/chats/1/tasks/one",
    startedAt: "2026-12-21T12:20:00Z",
    logText: "Half way",
    logAt: "2026-12-21T12:40:00Z",
    others: [{ key: "two", agentName: "Finch", number: 189, title: "Check it", href: "/chats/1/tasks/two" }],
};

const panel = { emptyNotice: { icon: "todos", title: "None", text: "" }, endedNotice: null } as never;

function draw(items: string[], task: CurrentTaskData | null) {
    return mount(ChatTasksPanel, {
        props: { panel, items: items.map((key) => ({ key }) as PanelItemData), currentTask: task },
        global: {
            stubs: {
                PanelList: {
                    props: ["items"],
                    template: "<p data-list>{{ items.map((i) => i.key).join() }}</p>",
                },
            },
        },
    });
}

it("shows the current task and that of a subagent above the list, which holds them too", () => {
    const shown = draw(["one", "two", "three"], currentTask);

    expect(shown.get("[data-current-task]").text()).toContain("Current task");
    expect(shown.get("[data-current-task-title]").text()).toContain("Build the card");
    expect(shown.get("[data-current-task-other]").text()).toContain("Finch");
    expect(shown.get("[data-list]").text()).toBe("one,two,three");
});

it("keeps the current task in the list when it is the only one", () => {
    const shown = draw(["one"], currentTask);

    expect(shown.find("[data-current-task]").exists()).toBe(true);
    expect(shown.get("[data-list]").text()).toBe("one");
});

it("shows only the list without a current task", () => {
    const listed = draw(["one"], null);

    expect(listed.find("[data-current-task]").exists()).toBe(false);
    expect(listed.get("[data-list]").text()).toBe("one");
});
