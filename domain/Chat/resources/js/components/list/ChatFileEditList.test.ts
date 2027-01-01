// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { defineComponent, h } from "vue";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import type { ReloadOptions } from "@inertiajs/core";

const reload = vi.hoisted(() => vi.fn());
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell: { ...shell, menuOwners: ["Chat"] } }, url: "/chats/1/file-edits" }),
    router: { reload, on: () => () => undefined },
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
    displayPath: "/app/notes.md",
    editedAt: new Date(Date.now() - 125_000).toISOString(),
    added: 4,
    removed: 4,
    editKey: "c1",
    gitMove: null,
    contextMenu: { mark: "chat.changed-file/i1:c1" },
};

function deliver(options: ReloadOptions, files = [file]): void {
    const fileEditDetails = files.map(({ path, editKey }) => ({
        path,
        editKey,
        edits: [{ key: editKey, entries: rows }],
    }));
    options.onSuccess?.({ props: { fileEditDetails } } as unknown as Parameters<
        NonNullable<ReloadOptions["onSuccess"]>
    >[0]);
    options.onFinish?.({} as Parameters<NonNullable<ReloadOptions["onFinish"]>>[0]);
}

describe("ChatFileEditList", () => {
    beforeEach(() => {
        window.sessionStorage.clear();
        reload.mockReset().mockImplementation((options: ReloadOptions) => deliver(options));
    });

    it("shows what one merge brought in as one closed row that opens to its files", async () => {
        const brought = Array.from(
            { length: 40 },
            (_, index): ChatEditedFileData => ({
                ...file,
                path: `brought-${index}.txt`,
                displayPath: `brought-${index}.txt`,
                editKey: `m${index}`,
                gitMove: { type: "merge", call: "toolu-merge" },
            }),
        );
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [file, ...brought], openByDefault: false, showsWholeFile: false },
        });

        expect(view.get("[data-chat-git-move-label]").text()).toBe("Merge · 40 files");
        expect(view.findAll("[data-chat-edited-file]")).toHaveLength(1);

        await view.get("[data-chat-git-move] [aria-expanded]").trigger("click");

        expect(view.findAll("[data-chat-edited-file]")).toHaveLength(41);
        expect(reload).not.toHaveBeenCalled();
    });

    it("shows the file and counts in a closed row and preserves a manual choice when the default changes", async () => {
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [file], openByDefault: false, showsWholeFile: false },
        });

        expect(view.get("[data-chat-file-edit-added]").text()).toBe("+4");
        expect(view.get("[data-chat-file-edit-removed]").text()).toBe("−4");
        expect(view.get("[data-chat-file-edit-path]").text()).toBe("/app/notes.md");
        expect(view.get("[data-chat-file-edit-time]").text()).toBe("2 min ago");
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(0);
        expect(reload).not.toHaveBeenCalled();

        const toggle = view.get("[data-chat-edited-file] [aria-expanded]");
        await toggle.trigger("click");
        expect(reload).toHaveBeenCalledWith(
            expect.objectContaining({
                only: ["fileEditDetails"],
                data: { fileEdits: "c1" },
            }),
        );
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(8);

        await view.setProps({ openByDefault: true });
        await view.setProps({ openByDefault: false });
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(8);

        await toggle.trigger("click");
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(0);
        view.unmount();
    });

    it("loads the default open rows together and refreshes an open row when its edit changes", async () => {
        const second = { ...file, path: "other.md", displayPath: "other.md", editKey: "c2", contextMenu: null };
        reload.mockImplementation(() => undefined);
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [file, second], openByDefault: true, showsWholeFile: false },
        });
        await flushPromises();
        expect(reload).toHaveBeenCalledTimes(1);
        expect(reload.mock.lastCall?.[0].data).toEqual({ fileEdits: "c1,c2" });
        expect(view.findAll('[role="status"]')).toHaveLength(2);
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(0);
        deliver(reload.mock.lastCall?.[0], [file, second]);
        await flushPromises();
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(16);

        const updated = { ...file, editKey: "c3" };
        await view.setProps({ files: [updated, second] });
        expect(reload.mock.lastCall?.[0].data).toEqual({ fileEdits: "c3" });
        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(16);
        deliver(reload.mock.lastCall?.[0], [updated]);
        await flushPromises();
        expect(view.get("[data-chat-edited-file] [aria-expanded]").attributes("aria-expanded")).toBe("true");
        expect(view.find('[role="status"]').exists()).toBe(false);
        view.unmount();
    });

    it("says why a file has no counts and reads an open row again once its lines came", async () => {
        const named = { ...file, added: 0, removed: 0 };
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [named], openByDefault: true, showsWholeFile: false },
        });
        await flushPromises();
        expect(view.find("[data-chat-file-edit-added]").exists()).toBe(false);
        expect(view.find("[data-chat-file-edit-unknown]").exists()).toBe(true);

        await view.setProps({ files: [file] });
        await flushPromises();
        expect(reload).toHaveBeenCalledTimes(2);
        expect(view.get("[data-chat-file-edit-added]").text()).toBe("+4");
        view.unmount();
    });

    it("restores a manually opened row after remount and requests its lines again", async () => {
        const props = { files: [file], openByDefault: false, showsWholeFile: false };
        const view = mount(menuHosted(ChatFileEditList), { props });
        await view.get("[aria-expanded]").trigger("click");
        view.unmount();

        const reopened = mount(menuHosted(ChatFileEditList), { props });
        await flushPromises();
        expect(reload).toHaveBeenCalledTimes(2);
        expect(reopened.get("[aria-expanded]").attributes("aria-expanded")).toBe("true");
        expect(reopened.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(8);
        reopened.unmount();
    });

    it("anchors the shared disclosure header while its detail is open", async () => {
        const view = mount(menuHosted(ChatFileEditList), {
            props: { files: [file], openByDefault: false, showsWholeFile: false },
        });
        const header = view.get("[data-chat-edited-file-header]");
        const toggle = header.get("[aria-expanded]");

        expect(header.classes()).not.toContain("sticky");
        await toggle.trigger("click");
        expect(header.classes()).toContain("sticky");
        const detail = view.get("[data-disclosure-detail]");
        expect(toggle.attributes("aria-controls")).toBe(detail.attributes("id"));
        await toggle.trigger("click");
        expect(header.classes()).not.toContain("sticky");
        expect(view.find("[data-disclosure-detail]").exists()).toBe(false);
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

        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(8);

        await view.get("[data-chat-edited-file] [aria-expanded]").trigger("click");

        expect(view.findAll("[data-chat-file-edit] [data-code-line]")).toHaveLength(0);
        view.unmount();
    });
});
