// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ProcessItemData, ProcessListData } from "@generated/types/core";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/settings/processes/b?page=1" }),
    http: { onRequest: () => () => undefined },
    router: { on: () => () => undefined, reload },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

const { default: ProcessList } = await import("./ProcessList.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const MINUTE = 60_000;

function itemOf(changes: Partial<ProcessItemData>): ProcessItemData {
    return {
        id: "a",
        name: "tests",
        facts: "Test · #4 · Ada",
        state: { words: "Queued · 2nd", tone: "waiting", runningSince: null, elapsedMs: null, progress: null },
        hasEnded: false,
        href: "/settings/processes/a",
        stop: null,
        ...changes,
    };
}

function listOf(changes: Partial<ProcessListData>) {
    const processes = { items: [], slots: "3 of 4 places", hasOlder: false, emptyText: "No processes yet", ...changes };

    return mount(menuHosted(ProcessList), { props: { processes } });
}

describe("ProcessList", () => {
    it("counts the time of a process that runs and shows the time of one that ended", () => {
        const runningSince = new Date(Date.now() - 5 * MINUTE).toISOString();

        const list = listOf({
            items: [
                itemOf({
                    id: "a",
                    state: { words: "Running · :time", tone: "busy", runningSince, elapsedMs: null, progress: null },
                }),
                itemOf({
                    id: "b",
                    state: {
                        words: "Queued · 2nd",
                        tone: "waiting",
                        runningSince: null,
                        elapsedMs: null,
                        progress: null,
                    },
                }),
                itemOf({
                    id: "c",
                    state: {
                        words: "Passed · :time",
                        tone: "good",
                        runningSince: null,
                        elapsedMs: 2 * MINUTE,
                        progress: null,
                    },
                }),
            ],
        });

        const states = list.findAll("[data-state-badge]").map((state) => state.text());

        expect(states).toEqual(["Running · 5 min", "Queued · 2nd", "Passed · 2 min"]);
        expect(list.find("[data-process-slots]").text()).toBe("3 of 4 places");
    });

    it("reads the older ones only when asked", async () => {
        expect(
            listOf({ items: [itemOf({})] })
                .find("[data-process-list-older]")
                .exists(),
        ).toBe(false);

        await listOf({ items: [itemOf({})], hasOlder: true })
            .find("[data-process-list-older]")
            .trigger("click");

        expect(reload).toHaveBeenCalledWith(expect.objectContaining({ only: ["processes"] }));
    });

    it("says that there is nothing", () => {
        expect(listOf({}).text()).toContain("No processes yet");
    });
});
