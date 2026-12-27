import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { effectScope } from "vue";
import { useDelayedWork } from "./useDelayedWork";

beforeEach(() => {
    vi.useFakeTimers();
});

afterEach(() => {
    vi.useRealTimers();
});

describe("work that waits until nobody asks for it", () => {
    it("is done once, with what was given last", () => {
        const done: string[] = [];
        const scope = effectScope();
        const saving = scope.run(() => useDelayedWork((words: string) => done.push(words), 500))!;

        saving.askFor("a");
        vi.advanceTimersByTime(400);
        saving.askFor("ab");
        vi.advanceTimersByTime(499);

        expect(done).toEqual([]);
        expect(saving.isWaiting()).toBe(true);

        vi.advanceTimersByTime(1);

        expect(done).toEqual(["ab"]);
        expect(saving.isWaiting()).toBe(false);

        scope.stop();
    });

    it("is not done after it was dropped, nor once the component is gone", () => {
        const work = vi.fn();
        const scope = effectScope();
        const saving = scope.run(() => useDelayedWork(work, 500))!;

        saving.askFor();
        saving.drop();
        vi.advanceTimersByTime(500);

        saving.askFor();
        scope.stop();
        vi.advanceTimersByTime(500);

        expect(work).not.toHaveBeenCalled();
    });
});
