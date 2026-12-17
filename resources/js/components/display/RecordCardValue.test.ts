// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, describe, expect, it, vi } from "vitest";
import RecordCardValue from "./RecordCardValue.vue";

describe("RecordCardValue", () => {
    afterEach(() => {
        vi.useRealTimers();
    });

    it("counts a running time on in whole seconds and leaves an ended one still", async () => {
        vi.useFakeTimers();

        const running = mount(RecordCardValue, {
            props: { value: { text: null, elapsedMs: 41_500, isCounting: true } },
        });
        const ended = mount(RecordCardValue, {
            props: { value: { text: null, elapsedMs: 41_500, isCounting: false } },
        });

        expect(running.text()).toBe("41 s");

        await vi.advanceTimersByTimeAsync(2000);

        expect([running.text(), ended.text()]).toEqual(["43 s", "41 s"]);
    });

    it("shows a value written out as it is", () => {
        const shown = mount(RecordCardValue, {
            props: { value: { text: "12 of 30", elapsedMs: null, isCounting: false } },
        });

        expect(shown.text()).toBe("12 of 30");
    });
});
