// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { PageActionData, ProcessItemData, ProcessListData } from "@generated/types/core";

const reload = vi.fn();

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/settings/processes/b?page=1" }),
    useProp: () => ({ value: { value: null } }),
    http: { onRequest: () => () => undefined },
    router: { on: () => () => undefined, reload },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

const { default: ProcessList } = await import("./ProcessList.vue");
const { hosted } = await import("@shared/testing/pageActionHost");

const MINUTE = 60_000;

const STOP: PageActionData = {
    key: "stop",
    label: "Stop",
    icon: null,
    href: "/actions/stop/a",
    dialog: null,
    options: [],
    isDrafted: false,
    optionsLabel: null,
    only: [],
    confirm: null,
    isDownload: false,
    isDangerous: false,
    disabledReason: null,
    method: "post",
    adds: null,
};

function itemOf(changes: Partial<ProcessItemData>): ProcessItemData {
    return {
        id: "a",
        name: "tests",
        memory: null,
        facts: "Test · #4 · Ada",
        state: { words: "Queued · 2nd", tone: "waiting", runningSince: null, elapsedMs: null, progress: null },
        hasEnded: false,
        href: "/settings/processes/a",
        stop: null,
        ...changes,
    };
}

function listOf(changes: Partial<ProcessListData>) {
    const processes = {
        items: [],
        slots: "Long lane 3 of 4 · Short lane 0 of 1",
        hasOlder: false,
        emptyText: "No processes yet",
        ...changes,
    };

    return mount(hosted(ProcessList), { props: { processes } });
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
        expect(list.find("[data-process-slots]").text()).toBe("Long lane 3 of 4 · Short lane 0 of 1");
    });

    it("draws the bar inside the line that opens the process, and Stop beside it", () => {
        const state: ProcessItemData["state"] = {
            words: "Running",
            tone: "busy",
            runningSince: new Date().toISOString(),
            elapsedMs: null,
            progress: { percentage: 45, step: 1 },
        };

        const list = listOf({ items: [itemOf({ state, stop: STOP })] });
        const line = list.find("[data-process] > a");

        expect(line.find("[data-process-progress]").exists()).toBe(true);
        expect(line.find("[data-process-stop]").exists()).toBe(false);
        expect(list.find("[data-process] > [data-process-stop]").exists()).toBe(true);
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
