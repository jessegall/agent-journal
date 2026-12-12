// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it } from "vitest";
import ChatFileEditPanel from "./ChatFileEditPanel.vue";
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "edits",
    label: "File edits",
    href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/file-edits",
    component: { owner: "Chat", path: "components/display/ChatFileEditPanel" },
    emptyNotice: { icon: "file", title: "No files changed yet", text: "Files show here" },
};
const entries = Array.from({ length: 8 }, (_, index) => ({ type: "add", text: `line ${index}` }));
const edit: ChatFileEditData = {
    key: "c1",
    change: { id: "c1", path: "/app/notes.md", movedFrom: null, type: "update", added: 8, removed: 0, entries },
};

function choiceNamed(label: string): HTMLElement {
    const items = [...document.querySelectorAll<HTMLElement>("[data-chat-panel-view-menu] [role=menuitemradio]")];

    return items.find((item) => item.textContent?.trim() === label)!;
}

describe("ChatFileEditPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
        document.body.innerHTML = '<div data-chat-panel-options></div>';
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("puts its view options in the panel header, applies a choice at once and keeps it in the browser", async () => {
        const view = mount(ChatFileEditPanel, { props: { panel, items: [edit] }, attachTo: document.body });
        await flushPromises();

        expect(document.querySelector("[data-chat-panel-options] [data-chat-panel-view-menu]")).not.toBeNull();
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(5);

        choiceNamed("Every line").click();
        choiceNamed("Flush").click();
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);
        expect(view.get("[data-chat-file-edit]").classes()).not.toContain("rounded-md");
        expect(window.localStorage.getItem("chat-panel-length:edits")).toBe("all");
        expect(window.localStorage.getItem("chat-panel-look:edits")).toBe("flush");

        view.unmount();
    });

    it("opens with the choices the viewer kept", async () => {
        window.localStorage.setItem("chat-panel-length:edits", "all");
        const view = mount(ChatFileEditPanel, { props: { panel, items: [edit] }, attachTo: document.body });
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        view.unmount();
    });
});
