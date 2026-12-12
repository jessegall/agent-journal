// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import ChatActivityPanel from "./ChatActivityPanel.vue";
import type { ChatActivityData, ChatLayoutData, ChatPanelData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "terminal",
    label: "Terminal",
    href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/terminal",
    component: { owner: "Chat", path: "components/display/ChatActivityPanel" },
    emptyNotice: { icon: "activity", title: "No commands run yet", text: "Commands show here" },
};
const layout = { inputLabel: "Input", outputLabel: "Output", noOutputText: "No output yet." } as ChatLayoutData;
const line = {
    key: "t1",
    label: "Ran a command",
    line: "ls",
    icon: "activity",
    input: "{}",
    output: '{"stdout": "a.txt"}',
} as ChatActivityData;

describe("ChatActivityPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
        document.body.innerHTML = '<div data-chat-panel-options></div>';
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("shows one line each until the viewer chooses to see each with its input and output", async () => {
        const view = mount(ChatActivityPanel, { props: { panel, layout, items: [line] }, attachTo: document.body });
        await flushPromises();

        expect(view.find("[data-disclosure-detail]").exists()).toBe(false);

        const items = [...document.querySelectorAll<HTMLElement>("[data-chat-panel-view-menu] [role=menuitemradio]")];
        items.find((item) => item.textContent?.trim() === "With input and output")!.click();
        await flushPromises();

        expect(view.find("[data-disclosure-detail]").exists()).toBe(true);
        expect(window.localStorage.getItem("chat-panel-detail:terminal")).toBe("open");

        view.unmount();
    });
});
