// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { SubagentCallData, ChatTerminalLineData } from "@generated/types/chat";

interface Reload {
    data: { call: string };
    onSuccess: (page: { props: { subagentCalls: SubagentCallData[] } }) => void;
    onFinish: () => void;
}

const { reload } = vi.hoisted(() => ({ reload: vi.fn<(options: Reload) => void>() }));

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload, on: () => () => undefined },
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

const PRINTED: SubagentCallData = {
    key: "t1",
    input: "{}",
    output: null,
    command: { ...line, output: "A.php", isOutputLeftOut: false },
    refusal: null,
};

function shownLine(isOpen: boolean, changes: Partial<ChatTerminalLineData> = {}) {
    return mount(menuHosted(ChatTerminalLine), { props: { line: { ...line, ...changes }, isOpen } });
}

async function answer(outputs: SubagentCallData[]): Promise<void> {
    const options = reload.mock.lastCall![0];
    options.onSuccess({ props: { subagentCalls: outputs } });
    options.onFinish();

    await flushPromises();
}

describe("ChatTerminalLine", () => {
    beforeEach(() => reload.mockReset());

    it("shows a background process number beside its command", () => {
        const view = shownLine(false, { processLabel: "Process 12" });

        expect(view.text()).toContain("Process 12");
        expect(view.get("[data-chat-terminal-text]").text()).toBe("ls src");
    });

    it("reads what the command printed when it opens, and only once", async () => {
        const view = shownLine(false);
        expect(reload).not.toHaveBeenCalled();

        await view.setProps({ isOpen: true });
        expect(reload.mock.lastCall![0].data).toEqual({ call: "t1" });
        expect(view.find("[data-chat-terminal-reading]").exists()).toBe(true);

        await answer([PRINTED]);
        expect(view.get("[data-chat-terminal-output]").text()).toBe("A.php");

        await view.setProps({ isOpen: false });
        await view.setProps({ isOpen: true });
        expect(reload).toHaveBeenCalledTimes(1);
    });

    it("offers to read it again when that failed", async () => {
        const view = shownLine(true);
        await answer([]);

        await view.get("[data-chat-terminal-reading] button").trigger("click");
        await answer([PRINTED]);

        expect(view.get("[data-chat-terminal-output]").text()).toBe("A.php");
    });

    it("reads nothing for a command that came with its output or printed none", () => {
        shownLine(true, { output: "A.php", isOutputLeftOut: false });
        shownLine(true, { isOutputLeftOut: false });

        expect(reload).not.toHaveBeenCalled();
    });
});
