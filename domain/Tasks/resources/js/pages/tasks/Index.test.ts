// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import Index from "./Index.vue";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    usePage: () => ({ props: { projects: [], selectedProject: null, viewer: { id: "user-1" } } }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, post: () => undefined, on: () => () => undefined },
}));

const row = { id: "t1", number: 12, title: "Ship it", status: "started" as const, focusedBy: "Agent 2", project: null };

const provided = vi.hoisted(() => [] as string[]);

vi.mock("@library/hostProp", async (original) => {
    const actual = await original<typeof import("@library/hostProp")>();

    return {
        ...actual,
        provideHostProp: (propName: string) => {
            provided.push(propName);
            actual.provideHostProp(propName);
        },
    };
});

describe("the Tasks page", () => {
    it("lists the tasks with their state and the agent whose focus they are in", () => {
        const view = mount(Index, {
            props: {
                filters: { q: null, page: 1, holder: "any" as const },
                tasks: { rows: [row], total: 1, page: 1, lastPage: 1 },
                canDraft: false,
                reader: null,
            },
        });

        expect(view.get("[data-task-row='12']").text()).toContain("Working");
        expect(view.get("[data-task-row='12']").text()).toContain("In focus of Agent 2");
        expect(view.get("[data-tasks] a").attributes("href")).toBe("/tasks/12");
        // A form in the reader, such as a task's waits, reloads the reader after it sends, so the change shows.
        expect(provided).toContain("reader");
    });

    it("offers to show every task when the filters match none", () => {
        const view = mount(Index, {
            props: {
                filters: { q: "zebra", page: 1, holder: "any" as const },
                tasks: { rows: [], total: 0, page: 1, lastPage: 1 },
                canDraft: false,
                reader: null,
            },
        });

        expect(view.text()).toContain("No task matches these filters.");
    });

    it("shows the task states as tabs, the chosen one selected", () => {
        const view = mount(Index, {
            props: {
                filters: { q: null, page: 1, holder: "any" as const, state: "done" },
                tasks: { rows: [row], total: 1, page: 1, lastPage: 1 },
                canDraft: false,
                reader: null,
            },
        });

        const tabs = view.findAll("[data-task-states] [role=tab]");
        expect(tabs.map((tab) => tab.text())).toEqual(["Open", "Done", "All"]);
        expect(tabs[1]?.attributes("aria-selected")).toBe("true");
    });
});
