// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import type { TaskLogsData, TaskPageTargetData, TaskProofsData, TaskStreamEntryData } from "@generated/types/tasks";

type Callbacks = { onNetworkError: () => boolean; onHttpException: (response: { status: number }) => boolean };

const reloads: { data: Record<string, string>; callbacks: Callbacks }[] = [];
const scrollFetches: string[] = [];
const replaced: [string, unknown][] = [];

// The page's proofs prop as Inertia's useProp gives it: its value, whether it loads now and whether it was read. The
// mock below makes the state reactive, and the tests change it.
const proofsProp = vi.hoisted(() => ({ state: { value: undefined as unknown, loading: false, loaded: false } }));

vi.mock("@inertiajs/vue3", async () => {
    const { computed, reactive, toRef } = await import("vue");
    const state = reactive(proofsProp.state);
    proofsProp.state = state;

    return {
        useProp: () => ({
            value: computed(() => state.value),
            loading: toRef(state, "loading"),
            loaded: computed(() => state.loaded),
        }),
        // Inertia's infinite scroll as the page's metadata would draw it: more pages wait, and a fetch is counted.
        InfiniteScroll: {
            props: ["data", "as"],
            setup: (props: { data: string }) => ({ fetch: () => scrollFetches.push(props.data) }),
            template:
                '<component :is="as ?? \'div\'"><slot /><slot name="next" :fetch="fetch" :has-more="true" :loading="false" /><slot name="previous" :fetch="fetch" :has-more="true" :loading="false" /></component>',
        },
        router: {
            on: vi.fn(),
            reload: ({ data, ...callbacks }: { data: Record<string, string> } & Callbacks) =>
                reloads.push({ data, callbacks }),
            replaceProp: (name: string, value: unknown) => replaced.push([name, value]),
        },
    };
});

const { default: TaskLogsTab } = await import("./pages/tasks/TaskLogsTab.vue");
const { default: TaskProofsTab } = await import("./pages/tasks/TaskProofsTab.vue");

function entry(id: string, runNumber: number | undefined, text: string): TaskStreamEntryData {
    return {
        id,
        type: "log",
        at: `2026-11-22T10:0${id}:00+00:00`,
        actorType: "agent",
        actorId: "worker",
        runNumber,
        text,
    } as TaskStreamEntryData;
}

beforeEach(() => {
    reloads.length = 0;
    scrollFetches.length = 0;
});

describe("TaskLogsTab", () => {
    it("reads its first page when opened and shows the entries in order with their runs, markup as text", async () => {
        const view = mount(TaskLogsTab, { props: { logs: undefined } });
        expect(reloads[0].data).toEqual({});

        await view.setProps({
            logs: {
                newest: {
                    before: "",
                    entries: [entry("1", 5, "Read <b>the</b> schema."), entry("2", undefined, "Moved on.")],
                    olderBefore: "1,1",
                },
            } as TaskLogsData,
        });

        const items = view.findAll('ol[aria-label="Log entries"] li');
        expect(items.map((item) => item.find("p").text())).toEqual(["Read <b>the</b> schema.", "Moved on."]);
        expect(items[0].text()).toContain("Run 5");
        expect(items[1].text()).toContain("Run unknown");
        expect(view.find("ol b").exists()).toBe(false);
    });

    it("keeps new entries behind a New entries button while older entries are on screen", async () => {
        const view = mount(TaskLogsTab, { props: { logs: undefined } });
        const newest = { before: "", entries: [entry("3", 5, "Third.")], olderBefore: "2,0" };
        await view.setProps({ logs: { newest }, olderLogs: { before: "", entries: [], olderBefore: "2,0" } });

        await view
            .findAll("button")
            .find((button) => button.text() === "Show older")
            ?.trigger("click");
        expect(scrollFetches).toEqual([]);
        expect(reloads.at(-1)?.data).toEqual({ logs_before: "2,0" });
        expect(reloads.at(-1)?.callbacks).toMatchObject({ only: ["olderLogs"] });
        await view.setProps({
            olderLogs: {
                before: "2,0",
                entries: [entry("1", 5, "First."), entry("2", 5, "Second.")],
                olderBefore: "1,0",
            },
        });
        await view
            .findAll("button")
            .find((button) => button.text() === "Show older")
            ?.trigger("click");
        expect(scrollFetches).toEqual(["olderLogs"]);

        await view.setProps({
            logs: {
                newest: { before: "", entries: [entry("3", 5, "Third."), entry("4", 5, "Fourth.")] },
            } as TaskLogsData,
        });

        expect(view.findAll('ol[aria-label="Log entries"] li')).toHaveLength(3);
        const pending = view.findAll("button").find((button) => button.text() === "New entries (1)");
        expect(pending).toBeDefined();

        await pending?.trigger("click");
        expect(view.findAll('ol[aria-label="Log entries"] li')).toHaveLength(4);
    });
});

describe("TaskLogsTab without an older cursor", () => {
    it("disables Show older when the head has no older cursor", async () => {
        const view = mount(TaskLogsTab, { props: { logs: undefined } });
        await view.setProps({
            logs: { newest: { before: "", entries: [entry("1", 5, "Only.")] } } as TaskLogsData,
            olderLogs: { before: "", entries: [] },
        });

        const older = view.findAll("button").find((button) => button.text() === "Show older");

        expect(older?.attributes("disabled")).toBeDefined();
    });
});

describe("TaskProofsTab", () => {
    function proofsRead(value: TaskProofsData | null, loading = false): void {
        proofsProp.state.value = value;
        proofsProp.state.loading = loading;
        proofsProp.state.loaded = !loading;
    }

    const target = { number: "12" } as TaskPageTargetData;

    beforeEach(() => {
        replaced.length = 0;
        proofsRead(null, false);
        proofsProp.state.loaded = false;
    });

    it("reads nothing on mount and shows nothing before the proofs are selected", () => {
        const view = mount(TaskProofsTab, { props: { target } });

        expect(reloads).toEqual([]);
        expect(view.text()).toBe("");
    });

    it("says it is loading while the proofs are read", () => {
        proofsRead(null, true);
        const view = mount(TaskProofsTab, { props: { target } });

        expect(view.text()).toContain("Loading proofs");
    });

    it("says No proofs yet for a task with none, apart from a read that came back empty", () => {
        proofsRead({ after: null, proofs: [], nextAfter: null } as TaskProofsData);
        const empty = mount(TaskProofsTab, { props: { target } });
        proofsRead(null);
        const unavailable = mount(TaskProofsTab, { props: { target } });

        expect(empty.text()).toContain("No proofs yet");
        expect(unavailable.text()).toContain("These proofs are not available");
        expect(unavailable.text()).not.toContain("No proofs yet");
    });

    it("clears the proofs when a retry is refused for the same task", async () => {
        proofsRead(null);
        const view = mount(TaskProofsTab, { props: { target } });

        await view
            .findAll("button")
            .find((button) => button.text() === "Try again")
            ?.trigger("click");
        reloads[0].callbacks.onHttpException({ status: 403 });

        expect(replaced).toEqual([["proofs", null]]);
    });

    it("ignores a refusal that arrives after another task opened", async () => {
        proofsRead(null);
        const view = mount(TaskProofsTab, { props: { target } });

        await view
            .findAll("button")
            .find((button) => button.text() === "Try again")
            ?.trigger("click");
        await view.setProps({ target: { ...target, number: "13" } });
        reloads[0].callbacks.onHttpException({ status: 403 });

        expect(replaced).toEqual([]);
    });

    it("asks Inertia's scroll for the older proofs on request", async () => {
        proofsRead({ after: null, proofs: [], nextAfter: null } as TaskProofsData);
        const view = mount(TaskProofsTab, { props: { target } });

        await view
            .findAll("button")
            .find((button) => button.text() === "Show older proofs")
            ?.trigger("click");

        expect(scrollFetches).toEqual(["proofs"]);
    });

    it("still lists a check whose result has not come or whose receipt is gone", () => {
        proofsRead({
            after: null,
            proofs: [
                {
                    id: "c1",
                    operation: "acme verify",
                    runNumber: 5,
                    authorType: "agent",
                    authorId: "worker",
                    processRunId: "run-1",
                    registeredAt: "2026-11-22T10:00:00+00:00",
                },
            ],
            nextAfter: null,
        } as TaskProofsData);
        const view = mount(TaskProofsTab, { props: { target } });

        expect(view.text()).toContain("acme verify");
        expect(view.text()).toContain("Waiting for its result");
        expect(view.text()).toContain("Process run run-1, no receipt yet");
    });
});
