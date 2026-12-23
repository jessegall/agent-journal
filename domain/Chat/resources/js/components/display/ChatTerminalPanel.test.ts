// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: ChatTerminalPanel } = await import("./ChatTerminalPanel.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");
import type { ChatLayoutData, ChatPanelData, ChatTerminalLineData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "terminal",
    emptyNotice: { icon: "term", title: "No commands run yet", text: "Commands show here" },
    endedNotice: null,
};
const layout = {} as ChatLayoutData;
const listed: ChatTerminalLineData = {
    key: "t1",
    prompt: "$",
    text: "ls src",
    output: "A.php",
    refusal: null,
    contextMenu: { mark: "chat.command/i1:t1" },
    isOutputLeftOut: false,
    processLabel: "Process 12",
};
const refused: ChatTerminalLineData = {
    key: "t2",
    prompt: "#",
    text: "journal task list",
    output: null,
    refusal: "Not now.",
    contextMenu: { mark: "chat.command/i1:t2" },
    isOutputLeftOut: false,
    processLabel: null,
};

function terminal(items: ChatTerminalLineData[] | undefined) {
    return mount(menuHosted(ChatTerminalPanel), { props: { panel, layout, items }, attachTo: document.body });
}

describe("ChatTerminalPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
        document.body.innerHTML = "";
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("shows each command on one line behind its prompt, a refused one marked, above a waiting prompt", async () => {
        const view = terminal([listed, refused]);
        await flushPromises();

        const lines = view.findAll("[data-chat-terminal-line]").map((line) => ({
            prompt: line.attributes("data-chat-terminal-line"),
            text: line.get("[data-chat-terminal-text]").text(),
            isRefused: line.find("[data-chat-terminal-refused]").exists(),
        }));

        expect(lines).toEqual([
            { prompt: "$", text: "ls src", isRefused: false },
            { prompt: "#", text: "journal task list", isRefused: true },
        ]);
        expect(view.find("[data-terminal-prompt]").exists()).toBe(true);
        expect(view.find("[data-chat-terminal-output]").exists()).toBe(false);
        view.unmount();
    });

    it("opens a line to what it printed, or to why it was refused, and shuts it again", async () => {
        const view = terminal([listed, refused]);
        await flushPromises();
        const [first, second] = view.findAll("[data-chat-terminal-line] > button");

        await first!.trigger("click");
        await second!.trigger("click");
        expect(view.findAll("[data-chat-terminal-output]").map((output) => output.text())).toEqual([
            "A.php",
            "Not now.",
        ]);

        await first!.trigger("click");
        expect(view.findAll("[data-chat-terminal-output]")).toHaveLength(1);
        view.unmount();
    });

    it("shows only the waiting prompt while nothing ran", async () => {
        const view = terminal(undefined);
        await flushPromises();

        expect(view.find("[data-chat-terminal-line]").exists()).toBe(false);
        expect(view.find("[data-terminal-prompt]").exists()).toBe(true);
        view.unmount();
    });

    it("marks each line's button with its menu and gives it dots named after its command", () => {
        const view = terminal([listed]);
        const button = view.get("[data-chat-terminal-line] button[data-context-menu]");

        expect(button.attributes("data-context-menu")).toMatch(/^instance\//);
        expect(view.get("[data-chat-terminal-line] [data-item-menu]").attributes("aria-label")).toBe(
            "More actions for ls src",
        );
        view.unmount();
    });
});
