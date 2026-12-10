// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, reactive, ref } from "vue";

type Reload = {
    only: string[];
    data: Record<string, unknown>;
    onSuccess: (visit: { props: Record<string, unknown> }) => void;
    onCancelToken?: (token: { cancel: () => void }) => void;
};

const reloads: Reload[] = [];
const cleanups: Array<() => void> = [];
const generation = ref(0);
const revealed = ref(true);
const props = reactive<Record<string, unknown>>({});

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: Reload) => reloads.push(options),
        replaceProp: (name: string, value: unknown) => (props[name] = value),
        visit: vi.fn(),
    },
    usePage: () => ({ props }),
}));

vi.mock("@shared/protectedView", () => ({
    isRevealed: () => revealed.value,
    onPurge: (cleanup: () => void) => {
        cleanups.push(cleanup);

        return () => undefined;
    },
    protectedViewGeneration: generation,
    trackProtectedRead: () => () => undefined,
}));

vi.mock("@shared/liveConnection", () => ({ liveGeneration: ref(0) }));
const sends: Array<{ body: Record<string, unknown>; only: string[] }> = [];
const sending = ref(false);
vi.mock("@shared/keyedPost", () => ({
    useKeyedForm: () => ({
        form: { processing: false, errors: {} },
        uncertain: ref(undefined),
        checkingReceipt: ref(false),
        busy: sending,
        retry: vi.fn(),
        send: (_route: unknown, body: Record<string, unknown>, _outcome: unknown, only: string[]) => {
            sends.push({ body, only });
            sending.value = true;
        },
    }),
}));
vi.mock("@generated/routes/problems", () => ({
    change: () => ({}),
    help: () => ({}),
    settings: () => ({}),
}));

const { useProblems } = await import("./useProblems");
const { useShellOverlays } = await import("@shared/shellOverlays");

function summary(sequence: number, extra: Record<string, unknown> = {}) {
    return {
        ownerId: "owner",
        errors: 1,
        warnings: 0,
        transitionSequence: sequence,
        ...extra,
    };
}

// Inertia puts an answered reload's props on the page, then calls back.
function answer(reload: Reload, reply: Record<string, unknown>): void {
    Object.assign(props, reply);
    reload.onSuccess({ props: reply });
}

describe("the problems console reads", () => {
    beforeEach(() => {
        reloads.length = 0;
        cleanups.length = 0;
        revealed.value = true;
        useShellOverlays().isProblemsOpen.value = false;
        Object.assign(props, {
            problemConsole: undefined,
            problemHistory: undefined,
            viewer: { type: "owner", id: "owner" },
            problemSummary: summary(3),
        });
    });

    afterEach(() => vi.useRealTimers());

    it("gives no summary to anyone but the owner it names", () => {
        props.viewer = { type: "inbox-member", id: "sam" };

        expect(useProblems().summary.value).toBeUndefined();
    });

    it("reads nothing until the console opens, then reads the console", async () => {
        const problems = useProblems();
        expect(reloads).toHaveLength(0);

        problems.show();
        await nextTick();

        expect(reloads.at(-1)?.only).toEqual(["problemConsole"]);
    });

    it("cancels the read in flight when the filter changes and forgets the list it showed", async () => {
        const problems = useProblems();
        problems.show();
        await nextTick();
        const first = reloads.at(-1) as Reload;
        let cancelled = false;
        first.onCancelToken?.({ cancel: () => (cancelled = true) });
        answer(first, { problemConsole: { items: [{ id: "shown" }] } });

        problems.read({ severity: "warning" });

        expect(cancelled).toBe(true);
        expect(problems.console.value).toBeUndefined();
        expect(reloads.at(-1)?.data.problemSeverity).toBe("warning");
    });

    it("forgets everything on sign-out", async () => {
        const problems = useProblems();
        problems.show();
        await nextTick();
        answer(reloads.at(-1) as Reload, { problemConsole: { items: [] } });

        cleanups.forEach((cleanup) => cleanup());

        expect(problems.opened.value).toBe(false);
        expect(problems.handoffUrl.value).toBe("");
    });

    it("reads the changes after the first visit, announces them once and pulses the fix", async () => {
        vi.useFakeTimers();
        const problems = useProblems();
        props.problemSummary = summary(5);
        await nextTick();
        const changes = reloads.at(-1) as Reload;

        expect(changes.only).toEqual(["problemTransitions"]);
        expect(changes.data.transitionsAfter).toBe(3);

        changes.onSuccess({
            props: {
                problemTransitions: {
                    entries: [
                        {
                            sequence: 4,
                            type: "new",
                            label: "build-2 runs 6.1.4",
                            problemId: "p1",
                        },
                        {
                            sequence: 5,
                            type: "fixed",
                            label: "build-2 runs 6.2.0 now",
                            problemId: "p1",
                        },
                    ],
                    nextSequence: 5,
                    hasMore: false,
                    hasRetentionGap: false,
                },
            },
        });
        await vi.advanceTimersByTimeAsync(0);

        expect(problems.notice.value).toBe("build-2 runs 6.1.4. build-2 runs 6.2.0 now");
        expect(problems.pulse.value).toBe("Fixed · build-2 runs 6.2.0 now");
        expect(problems.ping.value).toBe(true);

        vi.advanceTimersByTime(4000);
        expect(problems.pulse.value).toBe("");
    });

    it("announces two changes that leave the count as it was, in order, and replays nothing", async () => {
        vi.useFakeTimers();
        const problems = useProblems();
        props.problemSummary = summary(5);
        await nextTick();
        const changes = reloads.at(-1) as Reload;

        answer(changes, {
            problemTransitions: {
                entries: [
                    { sequence: 4, type: "new", label: "build-3 is unreachable", problemId: "p2" },
                    { sequence: 5, type: "cleared", label: "build-3 answers again", problemId: "p2" },
                ],
                nextSequence: 5,
                hasMore: false,
                hasRetentionGap: false,
            },
        });
        await vi.advanceTimersByTimeAsync(0);
        const readCount = reloads.length;
        props.problemSummary = summary(5);
        await nextTick();

        expect(problems.notice.value).toBe("build-3 is unreachable. build-3 answers again");
        expect(reloads).toHaveLength(readCount);
    });

    it("keeps a drain to the bound the summary pinned and reads the next batch from where it stopped", async () => {
        vi.useFakeTimers();
        const problems = useProblems();
        props.problemSummary = summary(5);
        await nextTick();

        answer(reloads.at(-1) as Reload, {
            problemTransitions: {
                entries: [{ sequence: 4, type: "new", label: "first", problemId: "p3" }],
                nextSequence: 4,
                hasMore: true,
                hasRetentionGap: false,
            },
        });
        await vi.advanceTimersByTimeAsync(0);
        const second = reloads.at(-1) as Reload;

        expect(second.data.transitionsAfter).toBe(4);
        expect(problems.notice.value).toBe("");

        answer(second, {
            problemTransitions: {
                entries: [
                    { sequence: 5, type: "new", label: "second", problemId: "p4" },
                    { sequence: 6, type: "new", label: "after the bound", problemId: "p5" },
                ],
                nextSequence: 6,
                hasMore: false,
                hasRetentionGap: false,
            },
        });
        await vi.advanceTimersByTimeAsync(0);

        expect(problems.notice.value).toBe("first. second");
    });

    it("drops what it staged on a retention gap and starts again from the summary", async () => {
        vi.useFakeTimers();
        const problems = useProblems();
        props.problemSummary = summary(9);
        await nextTick();

        answer(reloads.at(-1) as Reload, {
            problemTransitions: { entries: [], nextSequence: 3, hasMore: false, hasRetentionGap: true },
        });
        await vi.advanceTimersByTimeAsync(0);

        expect(problems.notice.value).toBe("problems changed while you were away.");
        expect(problems.ping.value).toBe(false);
    });

    it("sends a write once through its keyed form and sends nothing while that write is busy", () => {
        sends.length = 0;
        sending.value = false;
        const problems = useProblems();

        problems.act("dismiss" as never, { id: "p1", version: 2 } as never);
        problems.act("dismiss" as never, { id: "p1", version: 2 } as never);

        expect(sends).toEqual([{ body: { action: "dismiss", id: "p1", version: 2 }, only: ["problemSummary"] }]);
    });

    it("sends the open group's section, zone and pinned local day with its continuation", () => {
        const problems = useProblems();
        problems.readHistory({ section: "fixed", older: true });

        expect(problems.historyParameters()).toEqual({
            historySection: "fixed",
            historyOlder: true,
            historyZone: Intl.DateTimeFormat().resolvedOptions().timeZone,
            historyDay: expect.stringMatching(/^\d{4}-\d{2}-\d{2}$/),
        });
    });
    it("moves an open group to the new local day at midnight and reads it again under that day", async () => {
        vi.useFakeTimers();
        vi.setSystemTime(new Date(2026, 11, 10, 23, 59, 0));
        const problems = useProblems();
        problems.show();
        await nextTick();
        problems.readHistory({ section: "fixed", older: false });
        answer(reloads.at(-1) as Reload, { problemConsole: { items: [] }, problemHistory: { items: [] } });
        const before = problems.historyParameters().historyDay;
        reloads.length = 0;

        await vi.advanceTimersByTimeAsync(2 * 60 * 1000);

        expect(problems.historyParameters().historyDay).not.toBe(before);
        expect(reloads.at(-1)?.only).toContain("problemHistory");
        expect(reloads.at(-1)?.data.historyDay).toBe(problems.historyParameters().historyDay);
    });
});
