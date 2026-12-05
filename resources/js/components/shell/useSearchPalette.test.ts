// @vitest-environment happy-dom
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";

type Answer = {
    status: string;
    hits: { recordId: string }[];
    continuation: string | null;
    hints: string[];
};
type Loaded = { status: "ok"; value: Answer } | { status: "invalid"; errors: Record<string, string> };

const answers: Array<(loaded: Loaded) => void> = [];
const asked: Record<string, unknown>[] = [];
const cleanups: Array<() => void> = [];

vi.mock("@/composables/protectedView", () => ({
    onPurge: (cleanup: () => void) => {
        cleanups.push(cleanup);

        return () => undefined;
    },
}));

type ReadOptions = {
    headers?: Record<string, string>;
    onSuccess?: (value: unknown) => void;
    onHttpException?: () => void;
    onFinish?: () => void;
};

// The palette reads through Inertia's useHttp; this one records each search and lets the test answer it.
vi.mock("@inertiajs/vue3", () => ({
    useHttp: (initial: Record<string, unknown>) => {
        const reading: Record<string, unknown> = {
            ...initial,
            transform: () => reading,
            cancel: () => undefined,
            get: (url: string, options: ReadOptions) =>
                new Promise<void>((resolve) => {
                    if (url.includes("sources")) {
                        options.onSuccess?.({ prefix: "", sources: [], nextAfter: null });
                        resolve();

                        return;
                    }
                    const words = decodeURIComponent(options.headers?.["X-Journal-Search-Words"] ?? "");
                    asked.push({ query: words, within: reading.within, limit: reading.limit, continuation: reading.continuation });
                    answers.push((loaded: Loaded) => {
                        if (loaded.status === "ok") {
                            options.onSuccess?.(loaded.value);
                        } else {
                            options.onHttpException?.();
                        }
                        options.onFinish?.();
                        resolve();
                    });
                }),
        };

        return reading;
    },
}));

const { SEARCH_DEBOUNCE_MS, useSearchPalette } = await import("./useSearchPalette");

function hit(id: string) {
    return { recordId: id };
}

function succeeded(value: Answer): Loaded {
    return { status: "ok", value };
}

describe("the search palette reads", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        answers.length = 0;
        asked.length = 0;
        cleanups.length = 0;
    });

    afterEach(() => vi.useRealTimers());

    it("searches once, 200 ms after the last keystroke", () => {
        const search = useSearchPalette();
        search.words.value = "dr";
        search.searchSoon();
        search.words.value = "dri";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS - 1);
        expect(asked).toHaveLength(0);
        vi.advanceTimersByTime(1);
        expect(asked).toEqual([{ query: "dri", within: null, limit: null, continuation: null }]);
    });

    it("drops an answer that arrives after a newer read started", async () => {
        const search = useSearchPalette();
        search.words.value = "old";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        search.words.value = "new";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        answers[1](
            succeeded({
                status: "complete",
                hits: [hit("new")],
                continuation: null,
                hints: [],
            }),
        );
        answers[0](
            succeeded({
                status: "complete",
                hits: [hit("old")],
                continuation: null,
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();

        expect(search.hits.value.map((found) => found.recordId)).toEqual(["new"]);
    });

    it("drops an answer that arrives after the palette closed", async () => {
        const search = useSearchPalette();
        search.words.value = "late";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        search.reset();

        answers[0](
            succeeded({
                status: "complete",
                hits: [hit("late")],
                continuation: null,
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();

        expect(search.answer.value).toBeNull();
        expect(search.hits.value).toEqual([]);
    });

    it("follows a pending search until it stalls and appends hits in order", async () => {
        const search = useSearchPalette();
        search.words.value = "driver";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        answers[0](
            succeeded({
                status: "pending",
                hits: [hit("a")],
                continuation: "c1",
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();
        answers[1](
            succeeded({
                status: "more",
                hits: [hit("b")],
                continuation: "c2",
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();

        expect(asked[1]).toEqual({
            query: "driver",
            within: null,
            limit: null,
            continuation: "c1",
        });
        expect(search.hits.value.map((found) => found.recordId)).toEqual(["a", "b"]);
        expect(answers).toHaveLength(2);
    });

    it("shows the empty result when the search finds nothing", async () => {
        const search = useSearchPalette();
        search.words.value = "nothing";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        answers[0](
            succeeded({
                status: "complete",
                hits: [],
                continuation: null,
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();

        expect(search.hits.value).toEqual([]);
        expect(search.answer.value?.status).toBe("complete");
        expect(search.failed.value).toBe(false);
    });

    it("starts from the first page when the server refuses a continuation", async () => {
        const search = useSearchPalette();
        search.words.value = "driver";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        answers[0](
            succeeded({
                status: "more",
                hits: [hit("a")],
                continuation: "c1",
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();

        void search.continueSearch("c1");
        answers[1]({ status: "invalid", errors: { continuation: "unreadable" } });
        await vi.runAllTimersAsync();

        expect(asked[2]).toEqual({
            query: "driver",
            within: null,
            limit: null,
            continuation: null,
        });
    });

    it("searches the same words again after a purge", async () => {
        const search = useSearchPalette();
        search.words.value = "driver";
        search.searchSoon();
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);
        answers[0](
            succeeded({
                status: "complete",
                hits: [hit("a")],
                continuation: null,
                hints: [],
            }),
        );
        await vi.runAllTimersAsync();

        cleanups.forEach((cleanup) => cleanup());
        expect(search.hits.value).toEqual([]);
        vi.advanceTimersByTime(SEARCH_DEBOUNCE_MS);

        expect(asked).toHaveLength(2);
    });
});
