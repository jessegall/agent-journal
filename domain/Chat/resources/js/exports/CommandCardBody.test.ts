// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { nextTick, ref } from "vue";
import { shell } from "@shared/testing/shellTesting";
import type { CommandCardData } from "@generated/types/chat";

const poll = { start: vi.fn(), stop: vi.fn() };
const usePoll = vi.fn((..._asked: unknown[]) => poll);

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
    usePoll,
}));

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
    beforeEach(() => vi.clearAllMocks());

    it("reads what the command printed again while its card is open and it runs", async () => {
        const isOpen = ref(false);
        const running = { ...card, isRunning: true };
        const shown = mount(CommandCardBody, {
            props: { card: running },
            global: { provide: { [recordCardOpenKey as symbol]: isOpen } },
        });

        expect(poll.start).not.toHaveBeenCalled();

        isOpen.value = true;
        await nextTick();

        expect(usePoll.mock.calls[0][1]).toMatchObject({ only: ["dock", "newestEntries"] });
        expect(poll.start).toHaveBeenCalledOnce();

        vi.clearAllMocks();
        await shown.setProps({ card });

        expect(poll.stop).toHaveBeenCalledOnce();
        expect(poll.start).not.toHaveBeenCalled();
    });

    it("reads nothing again on a card that never folds", () => {
        mount(CommandCardBody, { props: { card: { ...card, isRunning: true } } });

        expect(poll.start).not.toHaveBeenCalled();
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
