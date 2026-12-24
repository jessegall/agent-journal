// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, expect, it, vi } from "vitest";
import type { NextTimeData, RepeatData, TimeTriggerData } from "@generated/types/automation";
import { PREVIEW_PAUSE } from "../../composables/useNextTimes";
import RepeatFields from "./RepeatFields.vue";

const asked = vi.fn<(trigger: TimeTriggerData) => void>();
let answer: { times: NextTimeData[] } | Error;

vi.mock("@inertiajs/vue3", async () => ({
    router: {},
    usePage: () => ({ props: {} }),
    useHttp: (await import("@shared/testing/inertiaForms")).standInHttp((url, trigger) => {
        asked(trigger as TimeTriggerData);

        if (answer instanceof Error) throw answer;

        return answer;
    }),
}));

const ONCE: RepeatData = { type: "once", hours: 1, days: [], missedTimes: "only-last", until: null };

function fieldsWith(repeat: Partial<RepeatData>, localTime = "2027-02-01T09:00") {
    return mount(RepeatFields, {
        props: { localTime, timezone: "Europe/Amsterdam", modelValue: { ...ONCE, ...repeat } },
    });
}

async function showTimes(): Promise<void> {
    vi.advanceTimersByTime(PREVIEW_PAUSE);
    await flushPromises();
}

beforeEach(() => {
    vi.useFakeTimers();
    asked.mockClear();
    answer = { times: [] };
});

it("asks nothing more of a time that comes once", async () => {
    const fields = fieldsWith({});

    await showTimes();

    expect(fields.find("[data-repeat-missed-times]").exists()).toBe(false);
    expect(asked).not.toHaveBeenCalled();
});

it("shows the next times the server gives, with the one the clock moves", async () => {
    answer = {
        times: [
            { at: "2027-03-27T01:30:00Z", isMoved: false },
            { at: "2027-03-28T01:30:00Z", isMoved: true },
        ],
    };

    const fields = fieldsWith({ type: "every_day" }, "2027-02-01T02:30");

    await showTimes();

    expect(asked).toHaveBeenCalledWith({
        type: "time",
        localTime: "2027-02-01T02:30",
        timezone: "Europe/Amsterdam",
        repeat: { ...ONCE, type: "every_day" },
    });
    expect(fields.findAll("[data-next-time]")).toHaveLength(2);
    expect(fields.findAll("[data-next-time-moved]")).toHaveLength(1);
});

it("shows no times while the form is not complete, and says when none is left", async () => {
    answer = new Error("refused");

    const fields = fieldsWith({ type: "chosen_days" });

    await showTimes();
    expect(fields.find("[data-next-times]").exists()).toBe(false);

    answer = { times: [] };
    await fields.setProps({ modelValue: { ...ONCE, type: "chosen_days", days: [1] } });
    await showTimes();

    expect(fields.find("[data-no-next-time]").exists()).toBe(true);
});

it("gives the chosen days as numbers, in their order", async () => {
    const fields = fieldsWith({ type: "chosen_days", days: [5] });

    await fields.get('[data-choice="2"]').trigger("click");

    expect(fields.emitted("update:modelValue")!.at(-1)).toEqual([{ ...ONCE, type: "chosen_days", days: [2, 5] }]);
});

it("keeps every missed time when that is chosen", async () => {
    const fields = fieldsWith({ type: "every_day" });

    await fields.get('[data-segment="every-one"]').trigger("click");

    expect(fields.emitted("update:modelValue")!.at(-1)).toEqual([
        { ...ONCE, type: "every_day", missedTimes: "every-one" },
    ]);
});
