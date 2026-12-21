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
import type { ChatConversationData, ChatFileEditData } from "@generated/types/chat";

type MenuItemData = ChatConversationData["messageControls"][number];

const rows = Array.from({ length: 8 }, (_, index) => ({
    type: index % 2 === 0 ? "add" : "del",
    text: `line ${index}`,
}));
const edit: ChatFileEditData = {
    key: "c1",
    change: {
        path: "/app/notes.md",
        copy: "menus",
        added: 4,
        removed: 4,
        entries: rows,
    },
    isLong: true,
    shownLines: 5,
    showAllLabel: "Show all 8 lines",
    showFewerLabel: "Show fewer lines",
    contextMenu: { mark: "chat.changed-file/i1:c1" },
};

describe("ChatFileEditList", () => {
    it("shows each file with its counts and first lines, and opens to all of them", async () => {
        const view = mount(menuHosted(ChatFileEditList), { props: { edits: [edit] } });

        expect(view.get("[data-chat-file-edit-added]").text()).toBe("+4");
        expect(view.get("[data-chat-file-edit-removed]").text()).toBe("-4");
        expect(view.get("[data-chat-file-edit-path]").text()).toBe("/app/notes.md");
        expect(view.get("[data-chat-file-edit-copy]").text()).toContain("menus");
        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(5);

        await view.get("[data-chat-file-edit-toggle]").trigger("click");

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);
    });

    it("keeps the pane it scrolls in at the newest change", async () => {
        const Pane = defineComponent({
            props: { edits: { type: Array<ChatFileEditData>, required: true } },
            setup: (props) => () => h("div", { "scroll-region": "" }, h(ChatFileEditList, { edits: props.edits })),
        });
        const view = mount(menuHosted(Pane), { props: { edits: [edit] }, attachTo: document.body });
        await flushPromises();
        const pane = view.get("[scroll-region]").element as HTMLElement;
        pane.scrollTo = vi.fn();
        Object.defineProperty(pane, "scrollHeight", { value: 900, configurable: true });

        await view.setProps({ edits: [edit, { ...edit, key: "c2" }] });
        await flushPromises();

        expect(pane.scrollTo).toHaveBeenCalledWith(expect.objectContaining({ top: 900 }));

        view.unmount();
    });

    it("shows every line with no way to open when every line shows, and a flush row instead of a card", () => {
        const view = mount(menuHosted(ChatFileEditList), {
            props: { edits: [edit], showsEveryLine: true, isFlush: true },
        });

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);
        expect(view.find("[data-chat-file-edit-toggle]").exists()).toBe(false);
        expect(view.get("[data-chat-file-edit]").classes()).not.toContain("rounded-md");
    });

    it("shows all lines from its menu as its button does, as one state", async () => {
        let host: ReturnType<typeof provideMenuHost> | null = null;
        const Shell = defineComponent({
            setup: () => {
                host = provideMenuHost();

                return () => h(ChatFileEditList, { edits: [edit] });
            },
        });
        const view = mount(Shell, { attachTo: document.body });
        const header = view.get("[data-chat-file-edit] [data-context-menu]").element as HTMLElement;
        const showAll = {
            key: "show-all",
            label: "Show all 8 lines",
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
            groups: [{ key: "file", items: [showAll] }],
        };

        host!.open({ mark: header.dataset.contextMenu!, element: header, opener: header }, { left: 0, top: 0 }, menu);
        host!.choose(showAll, { choose: () => undefined });
        await flushPromises();

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(8);

        await view.get("[data-chat-file-edit-toggle]").trigger("click");

        expect(view.findAll("[data-chat-diff-row]")).toHaveLength(5);
        view.unmount();
    });
});
