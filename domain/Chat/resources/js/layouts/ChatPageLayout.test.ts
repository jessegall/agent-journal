// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { h } from "vue";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PageActionData, PagePanelData } from "@generated/types/core";

const visit = vi.fn();
type Answers = { onSuccess?: () => void; onHttpException?: () => void; onFinish?: () => void };
const post = vi.fn((_url: string, _data: unknown, options: Answers) => {
    options.onSuccess?.();
    options.onFinish?.();
});
const pinPost = vi.fn();
const optimistic = vi.fn((_update: (props: { layout: ChatLayoutData }) => { layout: ChatLayoutData }) => ({
    post: pinPost,
}));
let currentLayout: ChatLayoutData | undefined;
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell, layout: currentLayout }, url: "/chats/1" }),
    router: { visit, optimistic, on: () => () => undefined },
    useForm: (data: unknown) => ({
        post: (url: string, options: Answers) => post(url, data, options),
    }),
}));

const { hosted, menuHosted } = await import("@shared/testing/pageActionHost");
const { MenuBinding } = await import("@shared/menuActions");
const { default: chatMenuActions } = await import("../menuActions");

const { default: ChatPageLayout } = await import("./ChatPageLayout.vue");

const layout: ChatLayoutData = {
    title: "Talk",
    tabs: [
        {
            key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
            label: "Talk",
            href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA",
            closeUrl: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/close",
            moveUrl: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/move",
            count: 0,
            isWaiting: false,
            displayStatus: null,
            isPinned: false,
            contextMenu: null,
            openedRank: 0,
            position: 1,
            agent: null,
        },
    ],
    currentKey: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    tabsLabel: "Open chats",
    listHref: "/chats",
    contextMenu: { mark: "chat.chat/01JAAAAAAAAAAAAAAAAAAAAAAA" },
    menuSubject: "this chat",
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    offlineNotice: null,
    offlineCommand: null,
    offlineAction: null,
};

const panel: PagePanelData = {
    key: "chat",
    label: "Beside the chat",
    tabs: [
        {
            key: "activity",
            label: "Activity",
            icon: "activity",
            href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/activity",
        },
        { key: "terminal", label: "Terminal", icon: "term", href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/terminal" },
    ],
    backLabel: "Back to list",
    closeLabel: "Close the panel",
    widthLabel: "Resize the panel",
    menu: null,
};

const slots = { default: () => h("p", "Conversation") };

describe("ChatPageLayout", () => {
    beforeEach(() => {
        visit.mockClear();
        post.mockClear();
        pinPost.mockClear();
        optimistic.mockClear();
        currentLayout = undefined;
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it("shows the open chat alone on a phone, with how many other chats are open", async () => {
        vi.stubGlobal("matchMedia", () => ({ matches: true }));
        const other = { ...layout.tabs[0]!, key: "01JBBBBBBBBBBBBBBBBBBBBBBB", label: "Other", isPinned: true };
        const twoChats = { ...layout, tabs: [...layout.tabs, other] };
        const view = mount(menuHosted(ChatPageLayout), { props: { layout: twoChats, panel }, slots });

        expect(view.findAll("[data-chat-tab]").map((tab) => tab.text())).toEqual(["Talk+1"]);
    });

    it("draws one header with the chat's name and menu, and at the right Undock and then the panel button", () => {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout, panel }, slots });

        expect(page.get("[data-chat-bar]").text()).toContain("Talk");
        expect(page.find("[data-page-panel]").exists()).toBe(false);
        expect(page.find("[data-new-chat]").exists()).toBe(false);
        expect(page.get("[data-chat-bar]").element.lastElementChild?.previousElementSibling?.outerHTML).toContain(
            "data-float-chat",
        );
        expect(page.find("[data-chat-tabs-band] [data-chat-toolbar-menu]").exists()).toBe(true);
        expect(page.get("[data-chat-panel-button]").attributes("href")).toBe(
            "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/activity",
        );
    });

    function tabsOf(keys: string[], currentKey: string): ChatLayoutData {
        return {
            ...layout,
            currentKey,
            tabs: keys.map((key) => ({
                ...layout.tabs[0],
                key,
                href: `/chats/${key}`,
                closeUrl: `/chats/${key}/close`,
            })),
        };
    }

    it("puts a chat in its pinned position before the menu request finishes", () => {
        const [first, second, third] = ["first", "second", "third"];
        const shown = tabsOf([third, first, second], first);
        currentLayout = {
            ...shown,
            tabs: [
                { ...shown.tabs[0], position: 3, isPinned: true },
                { ...shown.tabs[1], position: 1 },
                { ...shown.tabs[2], position: 2 },
            ],
        };
        const href = "/chats/second/pin";

        chatMenuActions["chat.set-tab-pin"].execute(
            {
                type: "chat.set-tab-pin",
                isPinned: true,
                page: { href } as Parameters<(typeof chatMenuActions)["chat.set-tab-pin"]["execute"]>[0]["page"],
            },
            {
                binding: new MenuBinding({ key: "chat.chat", subject: second }),
                element: document.createElement("div"),
                forms: [],
                pageActions: { choose: vi.fn() },
                selectedText: "",
            },
        );

        const [update] = optimistic.mock.calls[0];
        const next = update({ layout: currentLayout });

        expect(next.layout.tabs.map(({ key, isPinned }) => [key, isPinned])).toEqual([
            [second, true],
            [third, true],
            [first, false],
        ]);
        expect(pinPost).toHaveBeenCalledWith(href, {}, expect.objectContaining({ only: ["layout"] }));
    });

    async function closeOpenTab(data: ChatLayoutData, key: string): Promise<void> {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout: data, panel }, slots });

        await page.find(`[data-tab-key="${key}"] button`).trigger("click");
    }

    it("leaves out the panel button while a panel is open", () => {
        const openPanel = { ...panel, openKey: "terminal", closeHref: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA" };
        const open = mount(menuHosted(ChatPageLayout), { props: { layout, panel: openPanel }, slots });

        expect(open.find("[data-chat-panel-button]").exists()).toBe(false);
        expect(open.get("[data-page-panel-tabs]").text()).toContain("Terminal");
    });

    it("shows the offline notice across the page only while the chat has one", () => {
        const offline = mount(menuHosted(ChatPageLayout), {
            props: { layout: { ...layout, offlineNotice: "Offline", offlineCommand: "journal chat a" }, panel },
            slots,
        });
        const online = mount(menuHosted(ChatPageLayout), { props: { layout, panel }, slots });

        expect(offline.find("[data-notice-bar]").text()).toContain("Offline");
        expect(offline.find("[data-notice-bar] [data-copyable-text] code").text()).toBe("journal chat a");
        expect(offline.html().indexOf("data-chat-bar")).toBeLessThan(offline.html().indexOf("data-notice-bar"));
        expect(online.find("[data-notice-bar]").exists()).toBe(false);
    });

    it("shows the button that solves the notice in the place of a command", () => {
        const offlineAction = {
            label: "Update by itself",
            href: "/ask",
            method: "post",
            options: [],
            only: [],
        } as unknown;
        const page = mount(hosted(ChatPageLayout), {
            props: {
                layout: { ...layout, offlineNotice: "Newer files", offlineAction: offlineAction as PageActionData },
                panel,
            },
            slots,
        });

        expect(page.get("[data-notice-bar] button").text()).toBe("Update by itself");
        expect(page.find("[data-notice-bar] [data-copyable-text]").exists()).toBe(false);
    });

    it("gives a pinned tab no close button", () => {
        const pinned = {
            ...layout,
            tabs: [
                { ...layout.tabs[0], isPinned: true },
                { ...layout.tabs[0], key: "02JBBBBBBBBBBBBBBBBBBBBBBB", href: "/chats/b", isPinned: false },
            ],
        };
        const page = mount(menuHosted(ChatPageLayout), { props: { layout: pinned, panel }, slots });

        expect(page.find(`[data-tab-key="${layout.currentKey}"] button`).exists()).toBe(false);
        expect(page.find('[data-tab-key="02JBBBBBBBBBBBBBBBBBBBBBBB"] button').exists()).toBe(true);
    });

    it("opens the chat to the left when the open tab closes", async () => {
        await closeOpenTab(tabsOf(["a", "b", "c"], "b"), "b");

        expect(post).toHaveBeenCalledWith("/chats/b/close", {}, expect.anything());
        expect(visit).toHaveBeenCalledWith("/chats/a", {});
    });

    it("opens the chat to the right when the first tab closes", async () => {
        await closeOpenTab(tabsOf(["a", "b"], "a"), "a");

        expect(visit).toHaveBeenCalledWith("/chats/b", {});
    });

    it("opens the chats page when the last tab closes", async () => {
        await closeOpenTab(tabsOf(["a"], "a"), "a");

        expect(visit).toHaveBeenCalledWith("/chats", {});
    });

    it("stays on the chat when another tab closes", async () => {
        await closeOpenTab(tabsOf(["a", "b"], "a"), "b");

        expect(post).toHaveBeenCalledWith("/chats/b/close", {}, expect.anything());
        expect(visit).not.toHaveBeenCalled();
    });

    function tabKeysIn(page: ReturnType<typeof mount>): (string | undefined)[] {
        return page.findAll("[data-tab-key]").map((tab) => tab.attributes("data-tab-key"));
    }

    it("takes a tab away before the server answers, and puts it back when the server refuses", async () => {
        post.mockImplementationOnce(() => undefined);

        const page = mount(menuHosted(ChatPageLayout), {
            props: { layout: tabsOf(["a", "b", "c"], "a"), panel },
            slots,
        });

        await page.find('[data-tab-key="b"] button').trigger("click");

        expect(tabKeysIn(page)).toEqual(["a", "c"]);

        post.mock.lastCall?.[2].onHttpException?.();
        await page.vm.$nextTick();

        expect(tabKeysIn(page)).toEqual(["a", "b", "c"]);
    });

    it("chooses the tab beside the open one at once when that closes", async () => {
        post.mockImplementationOnce(() => undefined);

        const page = mount(menuHosted(ChatPageLayout), { props: { layout: tabsOf(["a", "b"], "b"), panel }, slots });

        await page.find('[data-tab-key="b"] button').trigger("click");

        expect(tabKeysIn(page)).toEqual(["a"]);
        expect(
            page.find('[data-tab-key="a"] [aria-selected="true"], [data-tab-key="a"][aria-selected="true"]').exists(),
        ).toBe(true);
        expect(visit).not.toHaveBeenCalled();
    });

    it("opens a record a text links to in its tab beside the chat, and leaves any other link alone", async () => {
        const chat = "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA";
        const tab = { key: "documents", label: "Documents", icon: "documents" as const, href: `${chat}/documents` };
        const withTab = { ...panel, tabs: [...panel.tabs, tab] };
        const shown = mount(menuHosted(ChatPageLayout), {
            props: { layout, panel: withTab },
            slots: {
                default: () => [
                    h("a", { href: "/documents/5", "data-record": "" }, "Document 5"),
                    h("a", { href: "/rules/2", "data-other": "", onClick: (event: Event) => event.preventDefault() }),
                ],
            },
        });

        visit.mockClear();
        await shown.get("[data-record]").trigger("click");
        await shown.get("[data-other]").trigger("click");

        expect(visit).toHaveBeenCalledExactlyOnceWith(`${chat}/documents/5`, {
            preserveScroll: true,
            preserveState: true,
        });
    });
});
