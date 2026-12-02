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

const card = {
    id: "p1",
    number: "7",
    title: "Release",
    type: "build" as const,
    status: "started" as const,
    isFocused: false,
    finishedTasks: 2,
    cancelledTasks: 0,
    totalTasks: 5,
    isReadyToFinish: false,
};

describe("the Plans page", () => {
    it("lists the plans with their progress and links each to its page", () => {
        const view = mount(Index, {
            props: {
                filters: { q: null, page: 1 },
                plans: { rows: [{ card, project: null }], total: 1, page: 1, lastPage: 1 },
                canDraft: false,
                reader: null,
                phase: null,
                planTask: null,
                types: ["build", "fix", "research", "cleanup"] as const,
            },
        });

        expect(view.get("[data-plans] a").attributes("href")).toBe("/plans/7");
        // A form in the reader, such as Start plan, reloads the reader after it sends, so the plan's new state shows.
        expect(provided).toContain("reader");
        expect(view.get("[role='progressbar']").attributes("aria-valuetext")).toBe("2 of 5");
    });
});
