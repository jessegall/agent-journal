// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { computed, reactive } from "vue";
import type { PhaseTaskPageData, PlanOutlineData } from "@generated/types/plans";

const reloads: { data: Record<string, string>; only: string[]; reset?: string[] }[] = [];
const scrolls: string[] = [];
const pages = reactive(new Map<string, PhaseTaskPageData>());

vi.mock("@inertiajs/vue3", () => ({
    router: { on: vi.fn(), reload: (options: typeof reloads[number]) => reloads.push(options) },
    useProp: (path: string) => ({ value: computed(() => pages.get(path)) }),
    usePage: () => ({ url: "/plans/12" }),
    Link: { template: "<a><slot /></a>" },
    InfiniteScroll: {
        props: ["data", "as"],
        setup: (props: { data: string }) => ({
            fetch: () => scrolls.push(props.data),
            hasMore: computed(() => pages.get(props.data)?.nextAfter !== undefined),
        }),
        template: '<component :is="as"><slot /><slot name="next" :fetch="fetch" :has-more="hasMore" :loading="false" /></component>',
    },
}));

beforeEach(() => {
    reloads.length = 0;
    scrolls.length = 0;
    pages.clear();
});

const { default: PhaseOutline } = await import("./PhaseOutline.vue");

function heading(number: string, revision = 1) {
    return {
        number,
        title: `Phase title ${number}`,
        revision,
        finishedTasks: 0,
        cancelledTasks: 0,
        totalTasks: 60,
        isCurrent: number === "1",
    };
}

function tasks(phase: string, from: number, count: number): PhaseTaskPageData["records"] {
    return Array.from({ length: count }, (_, index) => ({
        number: `${phase}${from + index}`,
        title: `Task ${from + index} of phase ${phase}`,
        status: "open",
        stateLabel: "Open",
        hasWaits: false,
        url: `/tasks/${phase}${from + index}`,
    })) as PhaseTaskPageData["records"];
}

function outline(): PlanOutlineData {
    return { phases: [heading("1"), heading("2")], phasesAfter: "0" };
}

function page(phase: string, count: number, nextAfter?: string): PhaseTaskPageData {
    return { phase, revision: 1, isRevisionChanged: false, after: "0", records: tasks(phase, 1, count), nextAfter };
}

describe("PhaseOutline", () => {
    it("pages two expanded phases independently and focuses the first item appended", async () => {
        const view = mount(PhaseOutline, { props: { outline: outline() }, attachTo: document.body });
        for (const toggle of view.findAll("button[aria-expanded]")) await toggle.trigger("click");

        expect(reloads.map(({ only, data }) => ({ only, phase: data.phase }))).toEqual([
            { only: ["phaseTasks.phase1"], phase: "1" },
            { only: ["phaseTasks.phase2"], phase: "2" },
        ]);

        pages.set("phaseTasks.phase1", page("1", 50, "50"));
        pages.set("phaseTasks.phase2", page("2", 10));
        await flushPromises();

        await view.findAll("button").find((button) => button.text() === "Load more")?.trigger("click");
        expect(scrolls).toEqual(["phaseTasks.phase1"]);

        pages.set("phaseTasks.phase1", page("1", 60));
        await flushPromises();

        const phaseOne = view.findAll('ol[aria-label="Tasks of phase 1"] li');
        expect(phaseOne).toHaveLength(60);
        expect(document.activeElement).toBe(phaseOne[50].get("a").element);
        expect(view.findAll('ol[aria-label="Tasks of phase 2"] li')).toHaveLength(10);
        view.unmount();
    });

    it("resets the phase path when its revision moved", async () => {
        const view = mount(PhaseOutline, { props: { outline: outline() } });
        await view.findAll("button[aria-expanded]")[0].trigger("click");
        pages.set("phaseTasks.phase1", page("1", 50, "50"));
        await flushPromises();

        pages.set("phaseTasks.phase1", { ...page("1", 3), revision: 2, isRevisionChanged: true });
        await flushPromises();

        expect(reloads.at(-1)).toMatchObject({
            only: ["phaseTasks.phase1"],
            reset: ["phaseTasks.phase1"],
            data: { phase: "1", revision: 2 },
        });

        pages.set("phaseTasks.phase1", { ...page("1", 3), revision: 2 });
        await flushPromises();
        expect(view.findAll('ol[aria-label="Tasks of phase 1"] li')).toHaveLength(3);
        view.unmount();
    });

    it("marks the current phase in words", () => {
        expect(mount(PhaseOutline, { props: { outline: outline() } }).text()).toContain("Current phase");
    });
});
