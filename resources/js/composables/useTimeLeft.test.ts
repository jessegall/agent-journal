// @vitest-environment happy-dom
import { effectScope, nextTick, ref } from "vue";
import { describe, expect, it } from "vitest";
import type { ProcessProgressData } from "@/generated/types/core";
import { useTimeLeft } from "./useTimeLeft";

/** What is shown after each reading of how far the process is, with the seconds it ran by then. */
async function shownAfter(readings: [percentage: number, seconds: number][], step = 1): Promise<(number | null)[]> {
    const progress = ref<ProcessProgressData | null>(null);
    let elapsed = 0;
    const { minutesLeft } = effectScope().run(() =>
        useTimeLeft(
            () => progress.value,
            () => elapsed * 1000,
        ),
    )!;
    const shown: (number | null)[] = [];

    for (const [percentage, seconds] of readings) {
        elapsed = seconds;
        progress.value = { percentage, step };

        await nextTick();

        shown.push(minutesLeft.value);
    }

    return shown;
}

describe("useTimeLeft", () => {
    it("says how long it still takes once five guesses in a row agree", async () => {
        const steady: [number, number][] = [
            [20, 60],
            [25, 75],
            [30, 90],
            [35, 105],
            [40, 120],
        ];

        expect(await shownAfter(steady)).toEqual([null, null, null, null, 3]);
    });

    it("says nothing before a fifth of the work, while guesses differ, and for a next step", async () => {
        const early: [number, number][] = [1, 2, 3, 4, 5].map((percentage) => [percentage, percentage]);
        const uneven: [number, number][] = [
            [20, 10],
            [25, 60],
            [30, 65],
            [35, 200],
            [40, 210],
        ];

        expect((await shownAfter(early)).at(-1)).toBeNull();
        expect((await shownAfter(uneven)).at(-1)).toBeNull();
        expect(
            await shownAfter(
                [
                    [20, 60],
                    [25, 75],
                    [30, 90],
                    [35, 105],
                    [40, 120],
                ],
                2,
            ),
        ).toEqual([null, null, null, null, null]);
    });
});
