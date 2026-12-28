// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { PageActionData, ProcessItemData, ProcessListData } from "@generated/types/core";

const reload = vi.fn();
const request = vi.fn(async (_asked: { url: string }) => ({
    data: JSON.stringify({ progress: {}, memory: {}, lines: { a: "All passed" } }),
}));

vi.mock("@inertiajs/vue3", () => ({
    usePage: () => ({ props: { shell }, url: "/settings/processes" }),
    useProp: () => ({ value: { value: null } }),
    http: { onRequest: () => () => undefined, getClient: () => ({ request }) },
    router: { on: () => () => undefined, reload },
    Link: { props: ["href"], template: "<a :href='href'><slot /></a>" },
}));

vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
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
        type: "Test",
        command: "make test",
        emptyText: "No output",
        lane: "Short lane",
        memory: null,
        facts: "#4 · Ada",
        state: { words: "Queued · 2nd", tone: "waiting", runningSince: null, elapsedMs: null, progress: null },
        iconStatus: "open",
        hasEnded: false,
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
        openedId: null,
        ...changes,
    };

    return mount(hosted(ProcessList), { props: { processes } });
}

const ENDED: Partial<ProcessItemData> = {
    hasEnded: true,
    lane: null,
    iconStatus: "done",
    state: { words: "Passed · :time", tone: "good", runningSince: null, elapsedMs: 2 * MINUTE, progress: null },
};

describe("ProcessList", () => {
    beforeEach(() => request.mockClear());

    it("counts the time of a process that runs and shows the time of one that ended", () => {
        const runningSince = new Date(Date.now() - 5 * MINUTE).toISOString();
        const state = { words: "Running · :time", tone: "busy" as const, runningSince, elapsedMs: null, progress: null };

        const list = listOf({ items: [itemOf({ state }), itemOf({ id: "b" }), itemOf({ id: "c", ...ENDED })] });
        const values = list.findAll("[data-record-card-value]").map((value) => value.text());

        expect(values[0]).toContain("Running · 5 min");
        expect(values[1]).toBe("Queued · 2nd");
        expect(values[2]).toContain("Passed · 2 min");
        expect(list.find("[data-process-slots]").text()).toBe("Long lane 3 of 4 · Short lane 0 of 1");
    });

    it("says under the line its lane, its memory, its number and its agent", () => {
        const memory = { words: "332 MB", source: "Measured" };
        const list = listOf({ items: [itemOf({ memory }), itemOf({ id: "c", ...ENDED })] });
        const [waiting, ended] = list.findAll("[data-card-facts]");

        expect(waiting.get("[data-process-lane]").text()).toBe("Short lane");
        expect(waiting.get("[data-process-memory]").text()).toBe("332 MB");
        expect(waiting.text()).toContain("#4 · Ada");
        expect(ended.find("[data-process-lane]").exists()).toBe(false);
    });

    it("opens a row in place with its command and what it printed, beside others that stand open", async () => {
        const list = listOf({ items: [itemOf(ENDED), itemOf({ id: "b" })] });
        const [first, second] = list.findAll("[data-record-card-toggle]");

        expect(list.find("a").exists()).toBe(false);
        expect(list.find("[data-command-line]").exists()).toBe(false);
        expect(request).not.toHaveBeenCalled();

        await first.trigger("click");
        await second.trigger("click");
        await flushPromises();

        expect([first, second].map((toggle) => toggle.attributes("aria-expanded"))).toEqual(["true", "true"]);
        expect(list.get("[data-command-line]").text()).toBe("$ make test");
        expect(list.get("[data-command-output]").text()).toBe("All passed");

        await first.trigger("click");

        expect(first.attributes("aria-expanded")).toBe("false");
    });

    it("keeps a row open while the list is read again and its process ends", async () => {
        const processes = { items: [itemOf({})], slots: "", hasOlder: false, emptyText: "", openedId: null };
        const list = mount(hosted(ProcessList), { props: { processes } });

        await list.get("[data-record-card-toggle]").trigger("click");
        await list.setProps({ processes: { ...processes, items: [itemOf({ id: "b" }), itemOf(ENDED)] } });

        expect(list.get('[data-process="a"] [data-record-card-toggle]').attributes("aria-expanded")).toBe("true");
        expect(list.get('[data-process="b"] [data-record-card-toggle]').attributes("aria-expanded")).toBe("false");
    });

    it("opens the process its address names and brings it in sight", () => {
        const scrollIntoView = vi.spyOn(Element.prototype, "scrollIntoView").mockImplementation(() => undefined);
        const list = listOf({ items: [itemOf({}), itemOf({ id: "b", ...ENDED })], openedId: "b" });

        expect(list.get('[data-process="b"] [data-record-card-toggle]').attributes("aria-expanded")).toBe("true");
        expect(scrollIntoView.mock.contexts).toEqual([list.get('[data-process="b"]').element]);
    });

    it("draws the bar in the line of the process, and Stop at its end", () => {
        const state: ProcessItemData["state"] = {
            words: "Running",
            tone: "busy",
            runningSince: new Date().toISOString(),
            elapsedMs: null,
            progress: { percentage: 45, step: 1 },
        };

        const list = listOf({ items: [itemOf({ state, stop: STOP })] });

        expect(list.find("[data-record-card-value] [data-process-progress]").exists()).toBe(true);
        expect(list.get("[data-record-card-action]").text()).toBe("Stop");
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
