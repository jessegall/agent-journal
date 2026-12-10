// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { ref } from "vue";
import type { TaskHeaderData, TaskDependencyActionsData, TaskDependenciesData } from "@generated/types/tasks";

const memory = ref({ task: "" });
const followed = {
    get task() {
        return memory.value.task;
    },
    set task(task: string) {
        memory.value.task = task;
    },
};
vi.mock("@inertiajs/vue3", () => ({
    router: { reload: vi.fn() },
    useRemember: () => memory,
    Link: { template: "<a><slot /></a>" },
}));
vi.mock("@generated/routes/tasks", () => ({ task: { url: ({ task }: { task: string }) => `/tasks/${task}` } }));

const { default: TaskDependenciesTab } = await import("./TaskDependenciesTab.vue");

const waits = {
    waitsFor: [
        { type: "task", isSatisfied: false, number: "24", title: "Prepare records", status: "started" },
        { type: "hidden", isSatisfied: false },
        {
            type: "task",
            isSatisfied: true,
            number: "25",
            title: "Check records",
            status: "open",
            skippedAt: "2026-11-22T10:00:00+00:00",
            skippedBy: "Owner",
            skipReason: "Done by hand.",
        },
    ],
    holdsUp: [{ type: "task", isSatisfied: false, number: "40", title: "Publish records", status: "open" }],
} as TaskDependenciesData;

/** The task the tab is about, with only what the tab reads. */
function taskOf(waits: TaskDependenciesData): { task: TaskHeaderData; dependencies: TaskDependenciesData } {
    return { task: { number: "31" } as TaskHeaderData, dependencies: waits };
}

const NO_ACTIONS = { canEdit: false, canSkip: false, choices: [] } as TaskDependencyActionsData;

describe("TaskDependenciesTab", () => {
    it("lists the prerequisite under Waits for with its state and the waiting task under Holds up", () => {
        const view = mount(TaskDependenciesTab, { props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" } });
        const waitsFor = view.get('section[aria-label="Waits for"]');
        const holdsUp = view.get('section[aria-label="Holds up"]');

        expect(waitsFor.text()).toContain("Task 24 · Prepare records");
        expect(waitsFor.text()).toContain("Started");
        expect(waitsFor.text()).toContain("Outstanding");
        expect(waitsFor.get("li").attributes("aria-label")).toBe("Task 31 waits for task 24");
        expect(holdsUp.text()).toContain("Task 40 · Publish records");
    });

    it("shows a hidden prerequisite only as one it cannot see, and a skipped wait with its reason", () => {
        const items = mount(TaskDependenciesTab, { props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" } }).findAll(
            'section[aria-label="Waits for"] li',
        );

        expect(items[1].text()).toContain("A prerequisite you cannot see");
        expect(items[1].find("a").exists()).toBe(false);
        expect(items[2].text()).toContain("Skipped by Owner");
        expect(items[2].text()).toContain("Done by hand.");
    });

    it("gives the followed link the focus again when the reader comes back", async () => {
        followed.task = "24";
        const view = mount(TaskDependenciesTab, {
            attachTo: document.body,
            props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" },
        });
        await flushPromises();

        expect(document.activeElement).toBe(view.get('a[data-task-number="24"]').element);
        expect(followed.task).toBe("");
        view.unmount();

        const later = mount(TaskDependenciesTab, {
            attachTo: document.body,
            props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" },
        });
        await flushPromises();

        expect(document.activeElement).not.toBe(later.get('a[data-task-number="24"]').element);
        later.unmount();
    });

    it("clears a followed task the waits no longer name, without focusing anything", async () => {
        followed.task = "99";
        const view = mount(TaskDependenciesTab, {
            attachTo: document.body,
            props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" },
        });
        await flushPromises();

        expect(followed.task).toBe("");
        expect(document.activeElement).toBe(document.body);
        view.unmount();
    });

    it("remembers the dependency the reader follows", async () => {
        followed.task = "";
        const view = mount(TaskDependenciesTab, {
            props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" },
        });

        await view.get('a[data-task-number="40"]').trigger("click");

        expect(followed.task).toBe("40");
        view.unmount();
        followed.task = "";
    });
});

describe("TaskDependenciesTab changes", () => {
    it("offers no change to a caller the domain gives none, and Add, Remove and Skip to an editor", () => {
        const reader = mount(TaskDependenciesTab, { props: { ...taskOf(waits), waitActions: NO_ACTIONS, historyKey: "wait" } });
        expect(reader.findAll("button").map((button) => button.text())).not.toContain("Add prerequisite");

        const editor = mount(TaskDependenciesTab, {
            props: { ...taskOf(waits), waitActions: { canEdit: true, canSkip: true, choices: [] }, historyKey: "wait" },
        });
        const labels = editor.findAll("button").map((button) => button.text());
        expect(labels).toContain("Add prerequisite");
        expect(labels).toContain("Remove");
        expect(labels).toContain("Skip");
    });
});
