// @vitest-environment happy-dom
import { http } from "@inertiajs/vue3";
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { TOGETHER_MILLISECONDS } from "@shared/processProgress";
import { sendProcess } from "@shared/testing/shownProcesses";
import ProcessMemory from "./ProcessMemory.vue";

vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

const GIVEN = { words: "332 MB", source: "Most at one moment" };

describe("ProcessMemory", () => {
    const request = vi.fn();

    beforeEach(() => {
        vi.useFakeTimers();
        request.mockReset();
        request.mockResolvedValue({
            data: JSON.stringify({ progress: {}, memory: { one: { ...GIVEN, words: "1.2 GB" } } }),
        });
        vi.spyOn(http, "getClient").mockReturnValue({ request } as never);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it("shows the memory as the server sends it while the process runs", async () => {
        const shown = mount(ProcessMemory, { props: { memory: GIVEN, runningId: "one" } });

        expect(shown.text()).toBe("332 MB");

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);

        expect(shown.text()).toBe("1.2 GB");

        sendProcess("one", { memory: { ...GIVEN, words: "2 GB" } });
        await vi.advanceTimersByTimeAsync(0);

        expect(shown.text()).toBe("2 GB");

        shown.unmount();
    });

    it("leaves one that ended as it is, and shows nothing when nobody knows", async () => {
        const ended = mount(ProcessMemory, { props: { memory: GIVEN, runningId: null } });
        const unknown = mount(ProcessMemory, { props: { memory: null, runningId: null } });

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);

        expect([ended.text(), unknown.text()]).toEqual(["332 MB", ""]);
        expect(request).not.toHaveBeenCalled();
    });
});
