// @vitest-environment happy-dom
import { http } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import type { ProcessProgressData } from "@/generated/types/core";
import { sendProcess } from "@shared/testing/shownProcesses";
import {
    FOLLOW_AGAIN_MILLISECONDS,
    TOGETHER_MILLISECONDS,
    useProcessEnd,
    useProcessLines,
    useProcessProgress,
} from "./processProgress";

vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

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

    it("says once for every place which processes are open, and gets the rest without asking", async () => {
        const first = mount(Shown, { props: { id: "one", given: { percentage: 12, step: 1 } } });
        const second = mount(Shown, { props: { id: "two" } });

        expect([first.text(), second.text()]).toEqual(["12%", "none"]);

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);

        expect([first.text(), second.text()]).toEqual(["45%", "none"]);
        expect(decodeURIComponent(request.mock.calls[0][0].url)).toContain("one");
        expect(decodeURIComponent(request.mock.calls[0][0].url)).toContain("two");

        sendProcess("two", { progress: { percentage: 80, step: 1 } });
        sendProcess("three", { progress: { percentage: 5, step: 1 } });
        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS - TOGETHER_MILLISECONDS);

        expect([first.text(), second.text()]).toEqual(["45%", "80%"]);
        expect(request).toHaveBeenCalledTimes(1);

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);

        expect(request).toHaveBeenCalledTimes(2);

        first.unmount();
        second.unmount();

        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS * 3);

        expect(request).toHaveBeenCalledTimes(2);
    });

    it("asks for nothing while nothing runs or nobody looks at the page", async () => {
        const ended = mount(Shown, { props: { id: null as never } });

        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS * 2);

        const hidden = vi.spyOn(document, "hidden", "get").mockReturnValue(true);
        const running = mount(Shown, { props: { id: "one" } });

        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS * 2);

        expect(request).not.toHaveBeenCalled();

        hidden.mockReturnValue(false);
        document.dispatchEvent(new Event("visibilitychange"));
        await vi.advanceTimersByTimeAsync(0);

        expect(running.text()).toBe("45%");

        ended.unmount();
        running.unmount();
    });

    it("puts new lines behind those it has, and reads once more when it missed some", async () => {
        const ended = vi.fn();

        const view = mount(
            defineComponent({
                setup() {
                    const lines = useProcessLines(
                        () => "one",
                        () => "$ make\nfirst",
                    );

                    useProcessEnd(() => "one", ended);

                    return () => h("pre", lines.value ?? "");
                },
            }),
        );

        request.mockResolvedValue({ data: JSON.stringify({ progress: {}, memory: {}, lines: { one: "first\n" } }) });
        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);

        sendProcess("one", { addition: { after: "first\n", text: "second\n" } });
        await vi.advanceTimersByTimeAsync(0);

        expect(view.element.textContent).toBe("$ make\nfirst\nsecond\n");
        expect(request).toHaveBeenCalledTimes(1);

        sendProcess("one", { addition: { after: "never seen\n", text: "fourth\n" } });
        await vi.advanceTimersByTimeAsync(0);

        expect(request).toHaveBeenCalledTimes(2);
        expect(ended).not.toHaveBeenCalled();

        sendProcess("one", { isOver: true });

        expect(ended).toHaveBeenCalledOnce();

        view.unmount();
    });
});
