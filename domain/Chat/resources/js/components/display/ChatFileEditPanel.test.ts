// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ReloadOptions } from "@inertiajs/core";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell }, url: "/chats/1/file-edits" }),
    router: {
        reload: (options: ReloadOptions) => {
            const page = { props: { fileEditDetails: [details] } };
            options.onSuccess?.(page as unknown as Parameters<NonNullable<ReloadOptions["onSuccess"]>>[0]);
            options.onFinish?.({} as Parameters<NonNullable<ReloadOptions["onFinish"]>>[0]);
        },
        on: () => () => undefined,
    },
}));

const { default: ChatFileEditPanel } = await import("./ChatFileEditPanel.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");
const { choosePanelView, panelHosted, panelViewOptions } = await import("@shared/testing/panelHost");
import type { ChatEditedFileData, ChatPanelData } from "@generated/types/chat";

const panel: ChatPanelData = {
    key: "edits",
    emptyNotice: { icon: "file", title: "No files changed yet", text: "Files show here" },
    endedNotice: null,
};
const file: ChatEditedFileData = {
    path: "/app/notes.md",
    displayPath: "/app/notes.md",
    editedAt: "2026-11-03T12:19:00+00:00",
    added: 1,
    removed: 1,
    editKey: "c1",
    gitMove: null,
    contextMenu: { mark: "chat.changed-file/i1:c1" },
};
const details = {
    path: file.path,
    editKey: file.editKey,
    edits: [
        {
            key: "c1",
            entries: [
                { type: "context", text: "kept" },
                { type: "add", text: "added" },
                { type: "del", text: "removed" },
            ],
        },
    ],
};

describe("ChatFileEditPanel", () => {
    beforeEach(() => {
        window.localStorage.clear();
    });

    afterEach(() => (document.body.innerHTML = ""));

    it("puts its view options in the panel's menu, applies a choice at once and keeps it in the browser", async () => {
        const view = mount(menuHosted(panelHosted(ChatFileEditPanel)), {
            props: { panel, items: [file] },
            attachTo: document.body,
        });
        await flushPromises();

        expect(panelViewOptions()).toHaveLength(2);
        expect(view.get("[data-chat-edited-file] [aria-expanded]").attributes("aria-expanded")).toBe("false");
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(0);

        choosePanelView("open");
        await flushPromises();
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(2);

        choosePanelView("whole");
        await flushPromises();
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(3);
        expect(window.localStorage.getItem("chat-file-edits:panel:opening")).toBe("open");
        expect(window.localStorage.getItem("chat-file-edits:panel:lines")).toBe("whole");

        view.unmount();
    });

    it("opens with the choices the viewer kept", async () => {
        window.localStorage.setItem("chat-file-edits:panel:opening", "open");
        window.localStorage.setItem("chat-file-edits:panel:lines", "whole");
        const view = mount(menuHosted(panelHosted(ChatFileEditPanel)), {
            props: { panel, items: [file] },
            attachTo: document.body,
        });
        await flushPromises();

        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(3);

        view.unmount();
    });
});
