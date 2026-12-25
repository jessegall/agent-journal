// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { ref } from "vue";
import type { TimeTriggerData } from "@generated/types/automation";
import NextTimesLine from "./NextTimesLine.vue";

vi.mock("../../composables/useNextTimes", () => ({
    useNextTimes: () => ({ times: ref([{ at: "2027-01-04T08:00:00Z", isMoved: false }]) }),
}));

const everyMonday = {
    type: "time",
    localTime: "2027-01-04T08:00",
    timezone: "UTC",
    repeat: { type: "chosen_days", days: [1], hours: 1, missedTimes: "last", until: null },
} as unknown as TimeTriggerData;

beforeEach(() => vi.useFakeTimers({ now: new Date("2026-12-25T13:00:00Z") }));
afterEach(() => vi.useRealTimers());

it("says from which day a repeat starts while that day has yet to come", () => {
    const line = mount(NextTimesLine, { props: { trigger: everyMonday } });

    expect(line.get("[data-next-times]").text()).toMatch(/^Starts/);
});

it("says what comes next once the first day of a repeat is over", () => {
    const line = mount(NextTimesLine, { props: { trigger: { ...everyMonday, localTime: "2026-12-07T08:00" } } });

    expect(line.get("[data-next-times]").text()).toMatch(/^Next/);
});

it("says what comes next for a time that comes once", () => {
    const once = { ...everyMonday, repeat: { ...everyMonday.repeat, type: "once" } } as TimeTriggerData;

    expect(
        mount(NextTimesLine, { props: { trigger: once } })
            .get("[data-next-times]")
            .text(),
    ).toMatch(/^Next/);
});
