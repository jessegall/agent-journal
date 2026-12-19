// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell } }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: ChatFileEditPanel } = await import("./ChatFileEditPanel.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");
const { choosePanelView, panelHosted, panelViewOptions } = await import("@shared/testing/panelHost");
import type { ChatFileEditData, ChatPanelData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "edits",
    emptyNotice: { icon: "file", title: "No files changed yet", text: "Files show here" },
};
const entries = Array.from({ length: 8 }, (_, index) => ({ type: "add", text: `line ${index}` }));
const edit: ChatFileEditData = {
    key: "c1",
    change: {
        id: "c1",
        driverRunId: "r1",
        path: "/app/notes.md",
        movedFrom: null,
        type: "update",
        added: 8,
        removed: 0,
        entries,
        createdAt: "2026-12-18T09:00:00Z",
        updatedAt: "2026-12-18T09:00:00Z",
        root: null,
    },
    isLong: true,
    shownLines: 5,
    showAllLabel: "Show all 8 lines",
    showFewerLabel: "Show fewer lines",
    contextMenu: { mark: "chat.changed-file/i1:c1" },
};

describe("ChatFileEditPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("puts its view options in the panel's menu, applies a choice at once and keeps it in the browser", async () => {
        const view = mount(menuHosted(panelHosted(ChatFileEditPanel)), {
            props: { panel, items: [edit] },
            attachTo: document.body,
        });
        await flushPromises();

        expect(panelViewOptions()).toHaveLength(2);
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(5);

        choosePanelView("all");
        choosePanelView("flush");
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);
        expect(view.get("[data-chat-file-edit]").classes()).not.toContain("rounded-md");
        expect(window.localStorage.getItem("chat-panel-length:edits")).toBe("all");
        expect(window.localStorage.getItem("chat-panel-look:edits")).toBe("flush");

        view.unmount();
    });

    it("opens with the choices the viewer kept", async () => {
        window.localStorage.setItem("chat-panel-length:edits", "all");
        const view = mount(menuHosted(panelHosted(ChatFileEditPanel)), {
            props: { panel, items: [edit] },
            attachTo: document.body,
        });
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        view.unmount();
    });
});
