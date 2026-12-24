// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ChatTerminalLineData } from "@generated/types/chat";

let seen: IntersectionObserverCallback[] = [];

class SeenObserver {
    constructor(callback: IntersectionObserverCallback) {
        seen.push(callback);
    }
    observe() {}
    unobserve() {}
    disconnect() {}
}

vi.stubGlobal("IntersectionObserver", SeenObserver);

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: ChatTerminalLine } = await import("./ChatTerminalLine.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");

const line: ChatTerminalLineData = {
    key: "t1",
    prompt: "$",
    text: "ls src",
    output: null,
    refusal: null,
    contextMenu: null,
    isOutputLeftOut: true,
    processLabel: null,
};

function shownLine(isOpen: boolean, changes: Partial<ChatTerminalLineData> = {}, more: object = {}) {
    return mount(menuHosted(ChatTerminalLine), { props: { line: { ...line, ...changes }, isOpen, ...more } });
}

async function showLine(): Promise<void> {
    await flushPromises();

    const entry = { isIntersecting: true, time: 1 } as IntersectionObserverEntry;
    for (const tell of seen) tell([entry], {} as IntersectionObserver);

    await flushPromises();
}

describe("ChatTerminalLine", () => {
    beforeEach(() => (seen = []));

    it("shows a background process number beside its command", () => {
        const view = shownLine(false, { processLabel: "Process 12" });

        expect(view.text()).toContain("Process 12");
        expect(view.get("[data-chat-terminal-text]").text()).toBe("ls src");
    });

    it("wants what the command printed once it is open and in sight", async () => {
        const view = shownLine(false);
        const wanted = () => view.findComponent(ChatTerminalLine).emitted("read") ?? [];
        await showLine();
        expect(wanted()).toHaveLength(0);

        const open = shownLine(true);
        const wantedOpen = () => open.findComponent(ChatTerminalLine).emitted("read") ?? [];
        expect(wantedOpen()).toHaveLength(0);
        expect(open.find("[data-chat-terminal-reading]").exists()).toBe(true);

        await showLine();
        expect(wantedOpen()).toHaveLength(1);

        await open.setProps({ readOutput: "A.php" });
        expect(open.get("[data-chat-terminal-output]").text()).toBe("A.php");
        expect(open.find("[data-chat-terminal-reading]").exists()).toBe(false);
    });

    it("offers to read it again when that failed", async () => {
        const view = shownLine(true, {}, { hasFailed: true });

        await view.get("[data-chat-terminal-reading] button").trigger("click");

        expect(view.findComponent(ChatTerminalLine).emitted("read")).toHaveLength(1);
    });

    it("wants nothing for a command that came with its output, printed none or was refused", async () => {
        const views = [
            shownLine(true, { output: "A.php", isOutputLeftOut: false }),
            shownLine(true, { isOutputLeftOut: false }),
            shownLine(true, { refusal: "Not now." }),
        ];
        await showLine();

        expect(views.map((view) => view.findComponent(ChatTerminalLine).emitted("read"))).toEqual([
            undefined,
            undefined,
            undefined,
        ]);
    });
});
