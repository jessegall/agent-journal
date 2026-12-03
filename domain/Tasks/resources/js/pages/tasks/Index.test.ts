// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { listPageLayout } from "@library/listPageTesting";
import Index from "./Index.vue";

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
    it("draws the tasks its page object lays out, and keeps the reader reloading after its forms send", () => {
        const view = mount(Index, {
            props: { layout: listPageLayout({ rows: [row] }), reader: undefined },
        });

        expect(view.get("[data-list-page-row='12']").text()).toContain("In focus of Agent 2");
        expect(view.get("[data-tasks] a").attributes("href")).toBe("/tasks/12");
        // A form in the reader, such as a task's waits, reloads the reader after it sends, so the change shows.
        expect(provided).toContain("reader");
    });
});
