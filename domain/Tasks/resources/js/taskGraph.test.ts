// @vitest-environment happy-dom
import { router } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { TaskGraph as TaskGraphProps } from "@generated/types/tasks";
import { computed, ref } from "vue";

type Outcome = {
    onAccepted?: () => void;
    onRefused?: (reason: string | null, field: string | null, code: string | null) => void;
    onConflict?: () => void;
    onUncertain?: () => void;
};

const sends: Array<{ url: string; body: unknown; outcome: Outcome; only: string[] }> = [];
const uncertain = ref<object>();
const processing = ref(false);

// The graph applies through a mounted keyed form; this one records each send and settles it when the test says.
vi.mock("@shared/keyedPost", () => ({
    useKeyedForm: () => ({
        form: { processing: false, errors: {} },
        uncertain,
        checkingReceipt: ref(false),
        busy: computed(() => processing.value || uncertain.value !== undefined),
        retry: vi.fn(),
        send: (url: string, body: unknown, outcome: Outcome, only: string[] = []) => {
            if (processing.value) return;
            processing.value = true;
            sends.push({ url, body, outcome, only });
        },
    }),
}));

const { default: TaskGraph } = await import("./pages/tasks/TaskGraph.vue");

function settle(each: (outcome: Outcome) => void): void {
    processing.value = false;
    each(sends.at(-1)!.outcome);
}

function graph(overrides: Partial<TaskGraphProps> = {}): TaskGraphProps {
    return {
        planId: "plan-1",
        version: "v1",
        nodes: [
            { id: "a", number: 1, title: "First", status: "open", address: "/tasks/1", canEditWaits: true },
            {
                id: "b",
                number: 2,
                title: "Second",
                status: "open",
                address: "/tasks/2",
                canEditWaits: false,
                reason: "Not yours",
            },
            { id: "c", number: 3, title: "Third", status: "open", address: "/tasks/3", canEditWaits: true },
        ],
        edges: [{ prerequisiteId: "a", dependentId: "b", isSatisfied: false }],
        ...overrides,
    };
}

describe("the task graph", () => {
    beforeEach(() => {
        sends.length = 0;
        uncertain.value = undefined;
        processing.value = false;
        vi.spyOn(router, "replace").mockImplementation(() => {});
    });

    it("draws one arrow from the prerequisite to the dependent", () => {
        const view = mount(TaskGraph, { props: graph() });

        expect(view.findAll("[data-edge]").map((path) => path.attributes("data-edge"))).toEqual(["a>b"]);
    });

    it("selects a chain on a node and fills the inspector, and Escape clears it and gives the focus back", async () => {
        const view = mount(TaskGraph, { props: graph(), attachTo: document.body });
        const first = view.get('[data-node="a"]');

        await first.trigger("click");
        expect(view.get('[aria-label="Selected task"]').text()).toContain("First");
        expect(view.get('[data-node="b"]').classes()).toContain("bg-sel");
        expect(view.get('[data-node="c"]').classes()).not.toContain("bg-sel");

        await view.get("section").trigger("keydown", { key: "Escape" });
        expect(view.find('[aria-label="Selected task"]').exists()).toBe(false);
        expect(document.activeElement).toBe(first.element);
        view.unmount();
    });

    it("names the chosen task in the address, so coming back to the graph chooses it again, and opens its page", async () => {
        const view = mount(TaskGraph, {
            props: { ...graph(), graphAddress: "/plans/1/graph", nodeAddress: (id: string) => `/plans/1/graph/${id}` },
        });

        await view.get('[data-node="a"]').trigger("click");
        const open = view.findAll("a").find((link) => link.text() === "Open task");

        expect(router.replace).toHaveBeenLastCalledWith(expect.objectContaining({ url: "/plans/1/graph/a" }));
        expect(open?.attributes("href")).toBe("/tasks/1");
    });

    it("keeps the facts of a task whose waits the caller may not change and disables the change with its reason", async () => {
        const view = mount(TaskGraph, { props: graph() });

        await view.get('[data-node="b"]').trigger("click");

        expect(view.get('[aria-label="Selected task"]').text()).toContain("Second");
        expect(view.get("aside button[disabled]").text()).toBe("Change waits");
        expect(view.get("#graph-change-reason").text()).toBe("Not yours");
    });

    it("marks the bottlenecks when asked", async () => {
        const view = mount(TaskGraph, { props: graph() });

        await view.get('[role="switch"]').trigger("click");

        expect(view.get('[data-node="a"]').text()).toContain("Bottleneck");
        expect(view.get('[data-node="c"]').text()).not.toContain("Bottleneck");
    });

    it("tells a plan with no tasks from a plan whose tasks wait for none", () => {
        const none = mount(TaskGraph, { props: graph({ nodes: [], edges: [] }) });
        const free = mount(TaskGraph, { props: graph({ edges: [] }) });

        expect(none.findAll("[data-node]")).toHaveLength(0);
        expect(none.text()).toContain("no tasks");
        expect(free.findAll("[data-node]")).toHaveLength(3);
        expect(free.find('[role="status"]').exists()).toBe(true);
    });

    it("shows Suggest off with its reason when no service gives an address", () => {
        const view = mount(TaskGraph, { props: graph() });
        const suggest = view.findAll("button").find((button) => button.text() === "Suggest");

        expect(suggest?.attributes("disabled")).toBeDefined();
        expect(view.find("#graph-suggest-reason").exists()).toBe(true);
    });

    it("draws Now and Suggested with both figures, an action bar and Discard back to the plain graph", async () => {
        const view = mount(TaskGraph, {
            props: graph({
                suggestion: {
                    baseVersion: "v1",
                    edges: [{ prerequisiteId: "a", dependentId: "c", isSatisfied: false }],
                },
                destinations: { apply: "/apply" },
            }),
        });
        const compare = view.get("[data-compare]");

        expect(compare.findAll("h3").map((heading) => heading.text())).toEqual(["Now", "Suggested"]);
        expect(compare.text()).toContain("Longest chain");
        expect(compare.find('[data-mark="added"]').exists()).toBe(true);
        expect(compare.find('[data-mark="removed"]').exists()).toBe(true);
        expect(view.get("[data-action-bar]").text()).toContain("Apply");

        await view.get("[data-action-bar]").findAll("button").at(-1)?.trigger("click");
        expect(view.find("[data-compare]").exists()).toBe(false);
    });

    it("offers Apply only with an address, and keeps the comparison on a conflict with Refresh suggestion", async () => {
        const without = mount(TaskGraph, { props: graph({ suggestion: { baseVersion: "v1", edges: [] } }) });

        expect(without.get("[data-action-bar]").text()).not.toContain("Apply");

        const view = mount(TaskGraph, {
            props: graph({ suggestion: { baseVersion: "v1", edges: [] }, destinations: { apply: "/apply" } }),
        });

        await view.get("[data-action-bar]").findAll("button")[0].trigger("click");
        settle((outcome) => outcome.onConflict?.());
        await view.vm.$nextTick();

        expect(view.find("[data-compare]").exists()).toBe(true);
        expect(view.get('[role="alert"]').text()).toContain("Refresh suggestion");
    });

    it("applies once on a double click and reads a refusal's code from the keyed outcome", async () => {
        const view = mount(TaskGraph, {
            props: graph({ suggestion: { baseVersion: "v1", edges: [] }, destinations: { apply: "/apply" } }),
        });
        const apply = view.get("[data-action-bar]").findAll("button")[0];

        await apply.trigger("click");
        await apply.trigger("click");
        expect(sends).toHaveLength(1);
        expect(sends[0].body).toEqual({ planId: "plan-1", baseVersion: "v1" });

        settle((outcome) => outcome.onRefused?.("Waits changed.", null, "task-graph-changed"));
        await view.vm.$nextTick();
        expect(view.get('[role="alert"]').text()).toContain("Refresh suggestion");
    });

    it("keeps the suggestion and offers Check result when the apply's reply is lost", async () => {
        const view = mount(TaskGraph, {
            props: graph({ suggestion: { baseVersion: "v1", edges: [] }, destinations: { apply: "/apply" } }),
        });

        await view.get("[data-action-bar]").findAll("button")[0].trigger("click");
        uncertain.value = sends[0];
        settle((outcome) => outcome.onUncertain?.());
        await view.vm.$nextTick();

        expect(view.find("[data-compare]").exists()).toBe(true);
        expect(view.get("[data-action-bar]").text()).toContain("Check result");
        await view.get("[data-action-bar]").findAll("button")[0].trigger("click");
        expect(sends).toHaveLength(1);
    });
});
