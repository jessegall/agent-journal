// @vitest-environment happy-dom
import { http } from "@inertiajs/vue3";
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { defineComponent, h } from "vue";
import type { ProcessItemData } from "@/generated/types/core";
import { sendProcess } from "@shared/testing/shownProcesses";
import { useProcessOutput } from "./processOutput";
import { FOLLOW_AGAIN_MILLISECONDS, TOGETHER_MILLISECONDS } from "./processProgress";

vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

const Row = defineComponent({
    props: { hasEnded: Boolean, isOpen: Boolean },
    setup(props) {
        const output = useProcessOutput(
            () => ({ id: "one", hasEnded: props.hasEnded }) as ProcessItemData,
            () => props.isOpen,
        );

        return () => h("pre", output.value ?? "nothing");
    },
});

describe("useProcessOutput", () => {
    const request = vi.fn();

    beforeEach(() => {
        vi.useFakeTimers();
        request.mockReset();
        request.mockResolvedValue({ data: JSON.stringify({ progress: {}, memory: {}, lines: { one: "first\n" } }) });
        vi.spyOn(http, "getClient").mockReturnValue({ request } as never);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it("asks for nothing while the row is closed", async () => {
        const row = mount(Row, { props: { hasEnded: true, isOpen: false } });

        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS * 2);

        expect(row.text()).toBe("nothing");
        expect(request).not.toHaveBeenCalled();
        row.unmount();
    });

    it("follows one that runs while its row is open, and stops when it is closed with what it had", async () => {
        const row = mount(Row, { props: { hasEnded: false, isOpen: true } });

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);
        sendProcess("one", { addition: { after: "first\n", text: "second\n" } });
        await flushPromises();

        expect(row.element.textContent).toBe("first\nsecond\n");
        expect(decodeURIComponent(request.mock.calls[0][0].url)).toMatch(/open.*one/);

        await row.setProps({ isOpen: false });
        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS * 2);

        expect(row.element.textContent).toBe("first\nsecond\n");
        expect(request).toHaveBeenCalledTimes(1);
        row.unmount();
    });

    it("reads the end once when the process ends under an open row, and never again", async () => {
        const row = mount(Row, { props: { hasEnded: false, isOpen: true } });

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);
        request.mockResolvedValue({
            data: JSON.stringify({ progress: {}, memory: {}, lines: { one: "first\nlast\n" } }),
        });
        await row.setProps({ hasEnded: true });
        await vi.advanceTimersByTimeAsync(FOLLOW_AGAIN_MILLISECONDS * 2);

        expect(row.element.textContent).toBe("first\nlast\n");
        expect(request).toHaveBeenCalledTimes(2);
        row.unmount();
    });
});
