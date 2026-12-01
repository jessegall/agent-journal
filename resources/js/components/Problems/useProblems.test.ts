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
const purgers: Array<() => void> = [];
const generation = ref(0);
const revealed = ref(true);
const props = reactive<Record<string, unknown>>({});

vi.mock("@inertiajs/vue3", () => ({
    router: {
        reload: (options: Reload) => reloads.push(options),
        visit: vi.fn(),
    },
    usePage: () => ({ props }),
}));

vi.mock("@/composables/protectedView", () => ({
    isRevealed: () => revealed.value,
    onPurge: (purger: () => void) => {
        purgers.push(purger);

        return () => undefined;
    },
    protectedViewGeneration: generation,
    trackProtectedRead: () => () => undefined,
}));

vi.mock("@/composables/useLiveConnection", () => ({ liveGeneration: ref(0) }));
vi.mock("@/composables/usePageChanges", () => ({
    appliedReadGeneration: ref(0),
}));
vi.mock("@/library/pageActions", () => ({ sendPageAction: vi.fn() }));
vi.mock("@/library/requestId", () => {
    let next = 0;

    return { newRequestId: () => `read-${++next}` };
});
vi.mock("@/routes/problems", () => ({
    change: () => ({}),
    help: () => ({}),
    settings: () => ({}),
}));

const { useProblems } = await import("./useProblems");
const { useShellOverlays } = await import("@/composables/useShellOverlays");

function summary(sequence: number, extra: Record<string, unknown> = {}) {
    return {
        ownerId: "owner",
        errors: 1,
        warnings: 0,
        transitionSequence: sequence,
        settingsRevision: 0,
        ...extra,
    };
}

function answer(reload: Reload, reply: Record<string, unknown>): void {
    const readKey = reload.data.problemReadKey;
    reload.onSuccess({
        props: Object.fromEntries(
            Object.entries(reply).map(([name, value]) => [name, { readKey, ...(value as object) }]),
        ),
    });
}

describe("the Problems console reads", () => {
    beforeEach(() => {
        reloads.length = 0;
        purgers.length = 0;
        revealed.value = true;
        useShellOverlays().isProblemsOpen.value = false;
        Object.assign(props, {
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

    it("cancels the read in flight when the filter changes and ignores its late answer", async () => {
        const problems = useProblems();
        problems.show();
        await nextTick();
        const first = reloads.at(-1) as Reload;
        let cancelled = false;
        first.onCancelToken?.({ cancel: () => (cancelled = true) });

        problems.read({ severity: "warning" });
        answer(first, { problemConsole: { rows: [{ id: "stale" }] } });

        expect(cancelled).toBe(true);
        expect(problems.console.value).toBeUndefined();
        expect(reloads.at(-1)?.data.problemSeverity).toBe("warning");
    });

    it("forgets everything on sign-out", async () => {
        const problems = useProblems();
        problems.show();
        await nextTick();
        answer(reloads.at(-1) as Reload, { problemConsole: { rows: [] } });

        purgers.forEach((purger) => purger());

        expect(problems.opened.value).toBe(false);
        expect(problems.conversationUrl.value).toBe("");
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
                    readKey: changes.data.transitionsReadKey,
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

        expect(problems.notice.value).toBe("build-2 runs 6.1.4. build-2 runs 6.2.0 now");
        expect(problems.pulse.value).toBe("Fixed · build-2 runs 6.2.0 now");
        expect(problems.ping.value).toBe(true);

        vi.advanceTimersByTime(4000);
        expect(problems.pulse.value).toBe("");
    });
});
