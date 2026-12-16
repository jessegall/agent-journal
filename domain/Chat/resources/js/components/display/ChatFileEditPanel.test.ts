// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { translate } from "@shared/translate";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: ChatFileEditPanel } = await import("./ChatFileEditPanel.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "edits",
    emptyNotice: { icon: "file", title: "No files changed yet", text: "Files show here" },
};
const entries = Array.from({ length: 8 }, (_, index) => ({ type: "add", text: `line ${index}` }));
const edit: ChatFileEditData = {
    key: "c1",
    change: { id: "c1", path: "/app/notes.md", movedFrom: null, type: "update", added: 8, removed: 0, entries },
    isLong: true,
    shownLines: 5,
    showAllLabel: "Show all 8 lines",
    showFewerLabel: "Show fewer lines",
    contextMenu: "chat.changed-file/i1:c1",
};

function choiceNamed(label: string): HTMLElement {
    const items = [...document.querySelectorAll<HTMLElement>("[data-panel-view-menu] [role=menuitemradio]")];

    return items.find((item) => item.textContent?.trim() === label)!;
}

describe("ChatFileEditPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
        document.body.innerHTML = "<div data-panel-options></div>";
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("puts its view options in the panel header, applies a choice at once and keeps it in the browser", async () => {
        const view = mount(menuHosted(ChatFileEditPanel), { props: { panel, items: [edit] }, attachTo: document.body });
        await flushPromises();

        expect(document.querySelector("[data-panel-options] [data-panel-view-menu]")).not.toBeNull();
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(5);

        choiceNamed(translate("chat.frontend.display.file_edit_panel.every_line")).click();
        choiceNamed(translate("chat.frontend.display.file_edit_panel.flush")).click();
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);
        expect(view.get("[data-chat-file-edit]").classes()).not.toContain("rounded-md");
        expect(window.localStorage.getItem("chat-panel-length:edits")).toBe("all");
        expect(window.localStorage.getItem("chat-panel-look:edits")).toBe("flush");

        view.unmount();
    });

    it("opens with the choices the viewer kept", async () => {
        window.localStorage.setItem("chat-panel-length:edits", "all");
        const view = mount(menuHosted(ChatFileEditPanel), { props: { panel, items: [edit] }, attachTo: document.body });
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        view.unmount();
    });
});
