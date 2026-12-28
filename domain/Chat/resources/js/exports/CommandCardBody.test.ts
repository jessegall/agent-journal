// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { http } from "@inertiajs/vue3";
import { ref } from "vue";
import { TOGETHER_MILLISECONDS } from "@shared/processProgress";
import { shell } from "@shared/testing/shellTesting";
import type { CommandCardData } from "@generated/types/chat";

const request = vi.fn();

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

vi.mock("@shared/echo", async () => (await import("@shared/testing/shownProcesses")).echoOfProcesses);
vi.mock("@shared/signedInActor", () => ({ signedInActorId: () => "ada" }));

const { default: CommandCardBody } = await import("./CommandCardBody.vue");
const { recordCardOpenKey } = await import("../components/display/recordCardOpen");

const card = {
    label: "Command",
    title: "npm test",
    command: "npm run test",
    output: "ok",
    emptyText: "Nothing printed yet",
    isRunning: false,
    action: null,
} as CommandCardData;

describe("CommandCardBody", () => {
    beforeEach(() => {
        vi.useFakeTimers();
        request.mockReset();
        vi.spyOn(http, "getClient").mockReturnValue({ request } as never);
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.restoreAllMocks();
    });

    it("shows what the command prints while its card is open and it runs, without asking for a value of the page", async () => {
        const isOpen = ref(false);
        const running = { ...card, isRunning: true, value: { processId: "one" } } as CommandCardData;

        request.mockResolvedValue({ data: JSON.stringify({ progress: {}, memory: {}, lines: { one: "half way" } }) });

        const shown = mount(CommandCardBody, {
            props: { card: running },
            global: { provide: { [recordCardOpenKey as symbol]: isOpen } },
        });

        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS * 2);
        expect(request).not.toHaveBeenCalled();

        isOpen.value = true;
        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS);

        expect(decodeURIComponent(request.mock.calls[0][0].url)).toContain("open[]=one");
        expect(shown.find("[data-command-output]").text()).toBe("half way");

        await shown.setProps({ card });
        await vi.advanceTimersByTimeAsync(TOGETHER_MILLISECONDS * 2);

        expect(shown.find("[data-command-output]").text()).toBe("ok");
        expect(request).toHaveBeenCalledTimes(1);
    });

    it("shows the command and what it printed as a terminal, and says so while nothing was printed", () => {
        const shown = mount(CommandCardBody, { props: { card } });

        expect(shown.find("[data-terminal-screen] [data-command-line]").text()).toBe("$ npm run test");
        expect(shown.find("[data-terminal-screen] [data-command-output]").text()).toBe("ok");

        const quiet = mount(CommandCardBody, { props: { card: { ...card, output: null } } });

        expect(quiet.find("[data-command-output]").text()).toBe("Nothing printed yet");
    });

    it("takes the listener a card gives every body without a warning", () => {
        const warn = vi.spyOn(console, "warn").mockImplementation(() => undefined);

        const shown = mount(CommandCardBody, { props: { card }, attrs: { onChanged: () => undefined } });

        expect(shown.text()).toContain("ok");
        expect(warn).not.toHaveBeenCalled();
    });
});
