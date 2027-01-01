// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { h, nextTick } from "vue";
import type { ChatLayoutData, ChatSwitcherData } from "@generated/types/chat";
import type { PageActionData, PagePanelData } from "@generated/types/core";
import { chatTab } from "../testing/chats";

const visit = vi.fn();
const reload = vi.fn();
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
let chatSwitcher: ChatSwitcherData | undefined;
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell, layout: currentLayout, chatSwitcher }, url: "/chats/1" }),
    router: { visit, reload, optimistic, on: () => () => undefined },
    useForm: (data: unknown) => ({
        post: (url: string, options: Answers) => post(url, data, options),
    }),
}));

vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: () => undefined }));

const { hosted, menuHosted } = await import("@shared/testing/pageActionHost");
const { MenuBinding } = await import("@shared/menuActions");
const { default: chatMenuActions } = await import("../menuActions");

const { default: ChatPageLayout } = await import("./ChatPageLayout.vue");

const layout: ChatLayoutData = {
    title: "Talk",
    tabs: [
        chatTab({
            key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
            href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA",
            closeUrl: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/close",
            moveUrl: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/move",
            position: 1,
        }),
    ],
    currentKey: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    tabsLabel: "Open chats",
    listHref: "/chats",
    contextMenu: { mark: "chat.chat/01JAAAAAAAAAAAAAAAAAAAAAAA" },
    menuSubject: "this chat",
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    notice: null,
    recordAddresses: [],
};

const notice = {
    text: "",
    detail: null,
    command: null,
    action: null,
    refusal: null,
    blocker: null,
    choice: null,
    since: null,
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
        reload.mockClear();
        post.mockClear();
        pinPost.mockClear();
        optimistic.mockClear();
        currentLayout = undefined;
        chatSwitcher = undefined;
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it("shows the open chat alone on a phone, with how many other chats are open", async () => {
        vi.stubGlobal("matchMedia", () => Object.assign(new EventTarget(), { matches: true }));
        const other = { ...layout.tabs[0]!, key: "01JBBBBBBBBBBBBBBBBBBBBBBB", label: "Other", isPinned: true };
        const twoChats = { ...layout, tabs: [...layout.tabs, other] };
        const view = mount(menuHosted(ChatPageLayout), { props: { layout: twoChats, panel }, slots });
        await nextTick();

        expect(view.findAll("[data-chat-tab]").map((tab) => tab.text())).toEqual(["Talk+1"]);
        expect(view.get("[data-chat-switcher-trigger]").attributes("data-chat-tab")).toBe(layout.currentKey);

        await view.get("[data-chat-switcher-trigger]").trigger("click");

        expect(reload).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({ only: ["chatSwitcher"] }));
        view.unmount();
    });

    it("opens the list from the button between the tabs and menu", async () => {
        vi.stubGlobal("matchMedia", () => Object.assign(new EventTarget(), { matches: false }));
        const recent = { ...layout.tabs[0], key: "recent", label: "Recent chat", href: "/chats/recent", count: 4 };
        chatSwitcher = {
            groups: [
                { label: "Open chats", items: layout.tabs },
                { label: "Recent", items: [recent] },
            ],
            previousKey: null,
            chatCount: 2,
            newChatHref: "/chats/new",
            listHref: "/chats",
        };
        const page = mount(menuHosted(ChatPageLayout), { props: { layout, panel }, slots });
        const tab = page.get('[role="tab"][aria-selected="true"]');

        expect(tab.attributes("aria-haspopup")).toBeUndefined();
        await tab.trigger("click");
        await tab.trigger("keydown", { key: "ArrowDown" });
        expect(reload).not.toHaveBeenCalled();

        const trigger = page.get("[data-chat-switcher-trigger]");
        expect(trigger.element.previousElementSibling?.querySelector('[role="tablist"]')).not.toBeNull();
        expect(trigger.element.nextElementSibling?.hasAttribute("data-chat-toolbar-menu")).toBe(true);
        await trigger.trigger("click");

        expect(reload).toHaveBeenCalledExactlyOnceWith(expect.objectContaining({ only: ["chatSwitcher"] }));
        const choices = page.get("[data-chat-choices]");
        expect(choices.find("[data-choice-mark]").exists()).toBe(false);
        expect(choices.get('[aria-current="page"]').text()).toBe("Talk");
        expect(choices.get('[href="/chats/recent"] [data-unread-badge]').text()).toBe("4");
        page.unmount();
    });

    it("draws one header with the chat's name and menu, and at the right Undock, Full screen and the panel button", () => {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout, panel }, slots });

        expect(page.get("[data-chat-bar]").text()).toContain("Talk");
        expect(page.find("[data-page-panel]").exists()).toBe(false);
        expect(page.find("[data-new-chat]").exists()).toBe(false);
        const atRight = [...page.get("[data-chat-bar]").element.children].slice(-3).map((part) => part.outerHTML);
        expect(atRight[0]).toContain("data-float-chat");
        expect(atRight[1]).toContain("data-chat-full-screen");
        expect(atRight[2]).toContain("data-chat-panel-button");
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

    it("keeps the open chats, the new one among them, above a chat whose agent gets ready", () => {
        const waiting = { ...tabsOf(["other", "new"], "new"), notice: { ...notice, text: "Offline" } };
        const page = mount(menuHosted(ChatPageLayout), { props: { layout: waiting, panel }, slots });

        expect(tabKeysIn(page)).toEqual(["other", "new"]);
        expect(page.find("[data-notice-bar]").exists()).toBe(true);
    });

    it("leaves out the panel button while a panel is open", () => {
        const openPanel = { ...panel, openKey: "terminal", closeHref: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA" };
        const open = mount(menuHosted(ChatPageLayout), { props: { layout, panel: openPanel }, slots });

        expect(open.find("[data-chat-panel-button]").exists()).toBe(false);
        expect(open.get("[data-page-panel-tabs]").text()).toContain("Terminal");
    });

    it("shows the offline notice across the page only while the chat has one", () => {
        const offline = mount(menuHosted(ChatPageLayout), {
            props: { layout: { ...layout, notice: { ...notice, text: "Offline", command: "journal chat a" } }, panel },
            slots,
        });
        const online = mount(menuHosted(ChatPageLayout), { props: { layout, panel }, slots });

        expect(offline.find("[data-notice-bar]").text()).toContain("Offline");
        expect(offline.find("[data-notice-bar] [data-copyable-text] code").text()).toBe("journal chat a");
        expect(offline.html().indexOf("data-chat-bar")).toBeLessThan(offline.html().indexOf("data-notice-bar"));
        expect(online.find("[data-notice-bar]").exists()).toBe(false);
    });

    it("shows the button that solves the notice in the place of a command", () => {
        const update = {
            label: "Update",
            href: "/ask",
            method: "post",
            options: [],
            only: [],
        } as unknown as PageActionData;
        const page = mount(hosted(ChatPageLayout), {
            props: {
                layout: { ...layout, notice: { ...notice, text: "Newer files", action: update } },
                panel,
            },
            slots,
        });

        expect(page.get("[data-notice-bar] button").text()).toBe("Update");
        expect(page.find("[data-notice-bar] [data-copyable-text]").exists()).toBe(false);
    });

    it("shows why there is no button beside the command", () => {
        const offline = { ...notice, text: "Offline", command: "journal chat a", blocker: "Machine offline" };
        const page = mount(hosted(ChatPageLayout), { props: { layout: { ...layout, notice: offline }, panel }, slots });

        expect(page.get("[data-notice-blocker]").text()).toBe("Machine offline");
        expect(page.find("[data-notice-bar] [data-copyable-text]").exists()).toBe(true);
    });

    it("shows a waiting terminal with its code, Allow and a quiet Deny", () => {
        const answer = { href: "/answer", method: "post", options: [], only: [] };
        const waiting = {
            ...notice,
            text: "Terminal waiting · laptop",
            detail: "Code ABC123",
            action: { ...answer, label: "Allow" } as unknown as PageActionData,
            refusal: { ...answer, label: "Deny" } as unknown as PageActionData,
        };
        const page = mount(hosted(ChatPageLayout), {
            props: { layout: { ...layout, notice: waiting }, panel },
            slots,
        });

        expect(page.get("[data-notice-detail]").text()).toBe("Code ABC123");
        expect(page.findAll("[data-notice-bar] button").map((button) => button.text())).toEqual(["Allow", "Deny"]);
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
        const documents = { ownStart: "/papers/", besideStart: `${chat}/documents/` };
        const withDocuments = { ...layout, recordAddresses: [documents] };
        const shown = mount(menuHosted(ChatPageLayout), {
            props: { layout: withDocuments, panel },
            slots: {
                default: () => [
                    h("a", { href: "/papers/5", "data-record": "" }, "Document 5"),
                    h("a", { href: "/notes/2", "data-other": "", onClick: (event: Event) => event.preventDefault() }),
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

describe("ChatPageLayout with a closed terminal", () => {
    const offline = {
        ...notice,
        text: "Terminal offline",
        command: "journal chat a",
        action: {
            label: "Continue headless",
            href: "/go",
            method: "post",
            options: [],
            only: [],
        } as unknown as PageActionData,
        choice: { title: "Terminal offline", place: "in the project folder · lamps" },
        isBusy: false,
    };
    const box = () => h("form", { "data-chat-composer": "" }, [h("textarea")]);

    function opened(shown: ChatLayoutData["notice"] = offline) {
        return mount(hosted(ChatPageLayout), {
            props: { layout: { ...layout, notice: shown }, panel },
            slots: { default: box },
            attachTo: document.body,
        });
    }

    type Page = ReturnType<typeof opened>;

    const dialog = (page: Page) => page.find("[data-chat-choice]");
    const isBlurred = (page: Page) => page.get("[data-chat-conversation]").classes().includes("blur-sm");
    const show = (page: Page, shown: ChatLayoutData["notice"]) =>
        page.setProps({ layout: { ...layout, notice: shown } });

    async function type(page: Page, text: string): Promise<void> {
        const field = page.get("textarea");

        (field.element as HTMLTextAreaElement).focus();
        await field.setValue(text);
    }

    afterEach(() => {
        document.body.innerHTML = "";
    });

    it("blurs the chat under a dialog with the command and the button", async () => {
        const page = opened();
        await flushPromises();

        expect(isBlurred(page)).toBe(true);
        expect(page.find("[data-notice-bar]").exists()).toBe(false);
        expect(dialog(page).text()).toContain("journal chat a");
        expect(dialog(page).text()).toContain("in the project folder · lamps");
        expect(dialog(page).text()).toContain("Continue headless");
        expect(page.get('[role="dialog"]').element).toBe(document.activeElement);
        expect(page.find("[data-page-panel-tabs] [data-chat-choice]").exists()).toBe(false);
        page.unmount();
    });

    it.each([
        ["the cross", (page: Page) => page.get('[role="dialog"] header button').trigger("click")],
        ["Esc", (page: Page) => page.get('[role="dialog"]').trigger("keydown", { key: "Escape" })],
        ["a click beside it", (page: Page) => page.get("[data-scrim]").trigger("click")],
    ])("is closed by %s, which brings the bar", async (_, close) => {
        const page = opened();
        await flushPromises();

        await close(page);

        expect(dialog(page).exists()).toBe(false);
        expect(isBlurred(page)).toBe(false);
        expect(page.find("[data-notice-bar]").exists()).toBe(true);
        page.unmount();
    });

    it("comes back once a message is typed, which stays in the box with the caret", async () => {
        const page = opened();
        await flushPromises();
        await page.get("[data-scrim]").trigger("click");

        await type(page, "h");
        await flushPromises();

        expect(dialog(page).exists()).toBe(true);
        expect((page.get("textarea").element as HTMLTextAreaElement).value).toBe("h");
        expect(document.activeElement).toBe(page.get("textarea").element);

        await page.get("textarea").trigger("keydown", { key: "Escape" });
        await type(page, "hi");

        expect(dialog(page).exists()).toBe(false);
        page.unmount();
    });

    it("stays while the agent starts, and leaves once it is connected", async () => {
        const page = opened();
        await flushPromises();

        await show(page, { ...offline, isBusy: true });
        expect(dialog(page).exists()).toBe(true);

        await show(page, null);
        expect(dialog(page).exists()).toBe(false);
        expect(isBlurred(page)).toBe(false);
        page.unmount();
    });

    it.each([
        ["is starting", { ...offline, isBusy: true }],
        ["has a line alone, as one that never had a terminal or may only be read", { ...offline, choice: null }],
    ])("does not open for a chat that %s", async (_, shown) => {
        const page = opened(shown);
        await flushPromises();

        expect(dialog(page).exists()).toBe(false);
        expect(isBlurred(page)).toBe(false);
        expect(page.find("[data-notice-bar]").exists()).toBe(true);
        page.unmount();
    });

    it("says why there is no button under the command", async () => {
        const page = opened({ ...offline, action: null, blocker: "Machine offline" });
        await flushPromises();

        expect(page.get("[data-chat-choice-blocker]").text()).toBe("Machine offline");
        expect(dialog(page).text()).not.toContain("Continue headless");
        page.unmount();
    });
});
