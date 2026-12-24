// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import type { CurrentTaskData } from "@generated/types/tasks";
import type { PanelItemData } from "@generated/types/core";

const props = { agentBar: { startLine: null, isOffline: false }, agentStop: { url: "/stop" } };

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
    others: [
        { key: "two", agentName: "Finch", number: 189, title: "Check it", href: "/chats/1/tasks/two", startedAt: null },
    ],
};

const panel = { emptyNotice: { icon: "todos", title: "None", text: "" }, endedNotice: null } as never;

function draw(items: string[], task: CurrentTaskData | null, keys = items) {
    const listed = items.map((key) => ({ key }) as PanelItemData);

    return mount(ChatTasksPanel, {
        props: { panel, items: { items: listed, keys, olderCounts: {} }, currentTask: task },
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

it("shows one small line per working agent above the list, which holds their tasks too, and no log line", () => {
    vi.setSystemTime(new Date("2026-12-21T12:45:00Z"));
    const shown = draw(["one", "two", "three"], currentTask);
    const lines = shown.findAll("[data-current-task-line]");

    expect(lines).toHaveLength(2);
    expect(lines[0].text()).toContain("Robin");
    expect(lines[0].text()).not.toContain("working on");
    expect(lines[0].text()).toContain("#188");
    expect(lines[0].text()).toContain("Build the card");
    expect(lines[0].get("[data-current-task-started]").text()).toBe("25 min");
    expect(lines[1].text()).toContain("Finch");
    expect(lines[1].find("[data-current-task-started]").exists()).toBe(false);
    expect(shown.get("[data-current-task]").text()).not.toContain("Current task");
    expect(shown.get("[data-list]").text()).toBe("one,two,three");
    vi.useRealTimers();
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

it("shows the tasks the list names, in its order, and none it only still holds", () => {
    const shown = draw(["one", "deleted", "two"], null, ["two", "one"]);

    expect(shown.get("[data-list]").text()).toBe("two,one");
});
