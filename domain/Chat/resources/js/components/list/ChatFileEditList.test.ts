// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell: { ...shell, menuOwners: ["Chat"] } } }),
    router: { reload: () => undefined, on: () => () => undefined },
}));

const { default: ChatFileEditList } = await import("./ChatFileEditList.vue");
const { menuHosted } = await import("@shared/testing/pageActionHost");
const { provideMenuHost } = await import("@shared/useContextMenu");
import type { ChatConversationData, ChatEditedFileData } from "@generated/types/chat";

type MenuItemData = ChatConversationData["messageControls"][number];

const rows = Array.from({ length: 8 }, (_, index) => ({
    type: index % 2 === 0 ? "add" : "del",
    text: `line ${index}`,
}));
const file: ChatEditedFileData = {
    path: "/app/notes.md",
    added: 4,
    removed: 4,
    edits: [{
        key: "c1",
        change: {
            path: "/app/notes.md",
            copy: "menus",
            added: 4,
            removed: 4,
            entries: rows,
        },
    }],
    contextMenu: { mark: "chat.changed-file/i1:c1" },
};

describe("ChatFileEditList", () => {
    it("shows the file and counts in a closed row and preserves a manual choice when the default changes", async () => {
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [file], openByDefault: false, showsWholeFile: false },
        });

        expect(view.get("[data-chat-file-edit-added]").text()).toBe("+4");
        expect(view.get("[data-chat-file-edit-removed]").text()).toBe("−4");
        expect(view.get("[data-chat-file-edit-path]").text()).toBe("/app/notes.md");
        expect(view.get("[data-chat-file-edit-copy]").text()).toContain("menus");
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(0);

        const toggle = view.get("[data-chat-edited-file] [aria-expanded]");
        await toggle.trigger("click");
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        await view.setProps({ openByDefault: true });
        await view.setProps({ openByDefault: false });
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        await toggle.trigger("click");
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(0);
    });

    it("keeps the pane it scrolls in at the newest change", async () => {
        const Pane = defineComponent({
            props: { files: { type: Array<ChatEditedFileData>, required: true } },
            setup: (props) => () => h("div", { "scroll-region": "" }, h(ChatFileEditList, {
                files: props.files,
                followsNewest: true,
                openByDefault: false,
                showsWholeFile: false,
            })),
        });
        const view = mount(menuHosted(Pane), { props: { files: [file] }, attachTo: document.body });
        await flushPromises();
        const pane = view.get("[scroll-region]").element as HTMLElement;
        pane.scrollTo = vi.fn();
        Object.defineProperty(pane, "scrollHeight", { value: 900, configurable: true });

        await view.setProps({ files: [{ ...file, edits: [{ ...file.edits[0], key: "c2" }] }] });
        await flushPromises();

        expect(pane.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ top: 900 }));

        view.unmount();
    });

    it("anchors the header to its scroll area while the file is open", async () => {
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [file], openByDefault: false, showsWholeFile: false },
        });
        const header = view.get("[data-chat-edited-file-header]");
        const toggle = header.get("[aria-expanded]");

        expect(header.classes()).not.toContain("sticky");
        await toggle.trigger("click");
        expect(header.classes()).toContain("sticky");
        await toggle.trigger("click");
        expect(header.classes()).not.toContain("sticky");
        view.unmount();
    });

    it("opens a file from its menu and closes it from the row", async () => {
        let host: ReturnType<typeof provideMenuHost> | null = null;
        const Shell = defineComponent({
            setup: () => {
                host = provideMenuHost();

                return () => h(ChatFileEditList, { files: [file], openByDefault: false, showsWholeFile: false });
            },
        });
        const view = mount(Shell, { attachTo: document.body });
        const header = view.get("[data-chat-edited-file] [data-context-menu]").element as HTMLElement;
        const showChanges = {
            key: "show-changes",
            label: "Show changes",
            icon: null,
            action: { type: "chat.set-expanded", subject: "i1:c1", isExpanded: true },
            items: [],
            disabledReason: null,
            dangerous: false,
            shortcut: null,
            display: "collapsed",
        } as MenuItemData;
        const menu = {
            key: "chat.changed-file",
            subject: "i1:c1",
            forms: [],
            groups: [{ key: "file", items: [showChanges] }],
        };

        host!.open({ mark: header.dataset.contextMenu!, element: header, opener: header }, { left: 0, top: 0 }, menu);
        host!.choose(showChanges, { choose: () => undefined });
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        await view.get("[data-chat-edited-file] [aria-expanded]").trigger("click");

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(0);
        view.unmount();
    });
});
