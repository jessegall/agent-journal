// @vitest-environment happy-dom
import { http } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { ProcessProgressData } from "@/generated/types/core";
import { READ_AGAIN_MILLISECONDS, useProcessProgress } from "./processProgress";

const Shown = defineComponent({
    props: { id: { type: String, default: null }, given: { type: Object, default: null } },
    setup(props) {
        const progress = useProcessProgress(
            () => props.id,
            () => props.given as ProcessProgressData | null,
        );

        return () => h("span", progress.value === null ? "none" : `${progress.value.percentage}%`);
    },
});

describe("useProcessProgress", () => {
    const request = vi.fn();

    beforeEach(() => {
        vi.useFakeTimers();
        request.mockReset();
        request.mockResolvedValue({ data: JSON.stringify({ progress: { one: { percentage: 45, step: 1 } } }) });
        vi.spyOn(http, "getClient").mockReturnValue({ request } as never);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it("reads the processes of every place on the page with one request, and rests between two", async () => {
        const first = mount(Shown, { props: { id: "one", given: { percentage: 12, step: 1 } } });
        const second = mount(Shown, { props: { id: "two" } });

        expect([first.text(), second.text()]).toEqual(["12%", "none"]);

        await vi.advanceTimersByTimeAsync(READ_AGAIN_MILLISECONDS);

        expect([first.text(), second.text()]).toEqual(["45%", "none"]);
        expect(request).toHaveBeenCalledTimes(1);
        expect(decodeURIComponent(request.mock.calls[0][0].url)).toContain("one");
        expect(decodeURIComponent(request.mock.calls[0][0].url)).toContain("two");

        first.unmount();
        second.unmount();

        await vi.advanceTimersByTimeAsync(READ_AGAIN_MILLISECONDS * 3);

        expect(request).toHaveBeenCalledTimes(1);
    });

    it("asks for nothing while nothing runs or nobody looks at the page", async () => {
        const ended = mount(Shown, { props: { id: null as never } });

        await vi.advanceTimersByTimeAsync(READ_AGAIN_MILLISECONDS * 2);

        const hidden = vi.spyOn(document, "hidden", "get").mockReturnValue(true);
        const running = mount(Shown, { props: { id: "one" } });

        await vi.advanceTimersByTimeAsync(READ_AGAIN_MILLISECONDS * 2);

        expect(request).not.toHaveBeenCalled();

        hidden.mockReturnValue(false);

        await vi.advanceTimersByTimeAsync(READ_AGAIN_MILLISECONDS);

        expect(running.text()).toBe("45%");

        ended.unmount();
        running.unmount();
    });
});
