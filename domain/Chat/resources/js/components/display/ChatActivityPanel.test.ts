// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import ChatActivityPanel from "./ChatActivityPanel.vue";
import { choosePanelView, panelHosted } from "@shared/testing/panelHost";
import type { ChatActivityData, ChatLayoutData, ChatPanelData } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", async (load) => ({
    ...(await load<object>()),
    usePage: () => ({ props: { shell } }),
}));

const panel: ChatPanelData = {
    key: "terminal",
    emptyNotice: { icon: "activity", title: "No commands run yet", text: "Commands show here" },
    endedNotice: null,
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
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("shows one line each until the viewer chooses to see each with its input and output", async () => {
        const view = mount(panelHosted(ChatActivityPanel), {
            props: { panel, layout, items: [line] },
            attachTo: document.body,
        });
        await flushPromises();

        expect(view.find("[data-disclosure-detail]").exists()).toBe(false);

        choosePanelView("open");
        await flushPromises();

        expect(view.find("[data-disclosure-detail]").exists()).toBe(true);
        expect(window.localStorage.getItem("chat-panel-detail:terminal")).toBe("open");

        view.unmount();
    });
});
