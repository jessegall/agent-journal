// @vitest-environment happy-dom
import { beforeEach, describe, expect, it, vi } from "vitest";
import { effectScope } from "vue";

type Visit = { data: { chartSources: string[] }; onSuccess: (page: unknown) => void };

const visits = vi.hoisted(() => [] as unknown[]);
const followed = vi.hoisted(() => new Map<string, () => void>());

vi.mock("@inertiajs/vue3", () => ({ router: { reload: (visit: unknown) => visits.push(visit) } }));
vi.mock("@shared/liveListening", () => ({
    followAnswer: (events: string[], _now: boolean, ask: () => void) => {
        events.forEach((event) => followed.set(event, ask));

        return () => events.forEach((event) => followed.delete(event));
    },
}));

const { chartNumbers } = await import("./chartNumbers");

const answer = (visit: unknown, source: string, table: string) =>
    (visit as Visit).onSuccess({
        props: { chartReply: { charts: [{ source, table, status: "ready", events: [".e"] }] } },
    });

beforeEach(() => {
    vi.useFakeTimers();
    visits.length = 0;
    followed.clear();
});

describe("chartNumbers", () => {
    it("reads every line of one moment in one request, the same line once", () => {
        const scope = effectScope();

        scope.run(() => ["a", "b", "a"].forEach((line) => chartNumbers.follow(line)));
        vi.runAllTimers();

        expect(visits).toHaveLength(1);
        expect((visits[0] as Visit).data.chartSources).toEqual(["a", "b"]);
        scope.stop();
    });

    it("reads a line again when its broadcast arrives, and keeps the later answer", () => {
        const scope = effectScope();
        const state = scope.run(() => chartNumbers.follow("c"))!;

        vi.runAllTimers();
        answer(visits[0], "c", "one");
        followed.get(".e")!();
        vi.runAllTimers();
        answer(visits[1], "c", "two");
        answer(visits[0], "c", "one");

        expect(state.numbers?.table).toBe("two");
        scope.stop();
        expect(followed.size).toBe(0);
    });
});
