// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import ChatTerminalPanel from "./ChatTerminalPanel.vue";
import type { ChatLayoutData, ChatPanelData, ChatTerminalLineData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "terminal",
    label: "Terminal",
    href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/terminal",
    component: { owner: "Chat", path: "components/display/ChatTerminalPanel" },
    emptyNotice: { icon: "term", title: "No commands run yet", text: "Commands show here" },
};
const layout = {} as ChatLayoutData;
const listed: ChatTerminalLineData = { key: "t1", prompt: "$", text: "ls src", output: "A.php", refusal: null };
const refused: ChatTerminalLineData = {
    key: "t2",
    prompt: "#",
    text: "journal task list",
    output: null,
    refusal: "Not now.",
};

function terminal(items: ChatTerminalLineData[] | undefined) {
    return mount(ChatTerminalPanel, { props: { panel, layout, items }, attachTo: document.body });
}

describe("ChatTerminalPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
        document.body.innerHTML = "<div data-chat-panel-options></div>";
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
        expect(view.find("[data-chat-terminal-prompt]").exists()).toBe(true);
        expect(view.find("[data-chat-terminal-output]").exists()).toBe(false);
        view.unmount();
    });

    it("opens a line to what it printed, or to why it was refused, and shuts it again", async () => {
        const view = terminal([listed, refused]);
        await flushPromises();
        const [first, second] = view.findAll("[data-chat-terminal-line] button");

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
        expect(view.find("[data-chat-terminal-prompt]").exists()).toBe(true);
        view.unmount();
    });
});
