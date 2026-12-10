// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@layouts/listPage.fixture";
import Index from "./Index.vue";
import TaskShow from "./partials/TaskShow.vue";
import type { TaskActionsData, TaskHeaderData } from "@generated/types/tasks";

vi.mock("@inertiajs/vue3", () => ({
    setLayoutProps: () => undefined,
    usePage: () => ({ props: { projects: [], selectedProject: null, viewer: { id: "user-1" } } }),
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
    router: { get: () => undefined, post: () => undefined, on: () => () => undefined },
}));

const row = {
    key: "12",
    label: "Task 12 · Ship it",
    line: "Global · Working · In focus of Agent 2",
    href: "/tasks/12",
    icon: "todos",
    mark: null,
    markLabel: null,
} as const;

const provided = vi.hoisted(() => [] as string[]);

vi.mock("@shared/useRecordQuery", async (original) => {
    const actual = await original<typeof import("@shared/useRecordQuery")>();

    return {
        ...actual,
        provideRecordQuery: (only: string[], address?: () => string) => {
            provided.push(...only);
            actual.provideRecordQuery(only, address);
        },
    };
});

describe("the Tasks page", () => {
    it("draws the tasks its page object lays out", () => {
        const view = mount(Index, { props: listPageLayout({ items: [row] }) });

        expect(view.get("[data-list-page-row='12']").text()).toContain("In focus of Agent 2");
        expect(view.get("[data-tasks] a").attributes("href")).toBe("/tasks/12");
    });

    it("keeps the task reloading after a form on one of its tabs sends", () => {
        const task = { number: "12", tabs: [] } as unknown as TaskHeaderData;
        const actions = { offersStart: false } as TaskActionsData;
        const dependencies = { waitsFor: [], holdsUp: [] };
        const tabComponent = { owner: "Tasks", path: "pages/tasks/TaskBriefTab" };

        mount(TaskShow, {
            props: { task, actions, dependencies, tab: "brief", tabComponent },
            global: { stubs: { Reader: true } },
        });

        // A form on a tab, such as a task's waits, reloads the task after it sends, so the change shows.
        expect(provided).toEqual(expect.arrayContaining(["task", "actions", "dependencies"]));
    });
});
