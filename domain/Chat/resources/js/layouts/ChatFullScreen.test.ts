// @vitest-environment happy-dom
import { flushPromises, mount } from "@vue/test-utils";
import { afterEach, beforeEach, describe, expect, it, vi } from "vitest";
import { shell } from "@shared/testing/shellTesting";
import { h, nextTick } from "vue";
import type { ChatLayoutData } from "@generated/types/chat";
import type { PagePanelData } from "@generated/types/core";
import { chatTab } from "../testing/chats";

const visit = vi.fn();
const reload = vi.fn();

vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: { shell }, url: "/chats/1" }),
    router: { visit, reload, on: () => () => undefined },
    useForm: () => ({ post: () => undefined }),
}));

vi.mock("@shared/useViewerEvent", () => ({ useViewerEvent: () => undefined }));

const { menuHosted } = await import("@shared/testing/pageActionHost");
const { useFullScreen } = await import("@shared/fullScreen");
const { openPopovers } = await import("@shared/openPopovers");
const { default: ChatPageLayout } = await import("./ChatPageLayout.vue");

const key = "01JAAAAAAAAAAAAAAAAAAAAAAA";

const layout: ChatLayoutData = {
    title: "Talk",
    tabs: [
        chatTab({
            key,
            href: `/chats/${key}`,
            closeUrl: `/chats/${key}/close`,
            moveUrl: `/chats/${key}/move`,
            position: 1,
        }),
    ],
    currentKey: key,
    tabsLabel: "Open chats",
    listHref: "/chats",
    contextMenu: { mark: `chat.chat/${key}` },
    menuSubject: "this chat",
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    notice: null,
    recordAddresses: [],
};

const panel: PagePanelData = {
    key: "chat",
    label: "Beside the chat",
    tabs: [{ key: "terminal", label: "Terminal", icon: "term", href: `/chats/${key}/terminal` }],
    openKey: "terminal",
    backLabel: "Back to list",
    closeLabel: "Close the panel",
    widthLabel: "Resize the panel",
    menu: null,
};

const slots = {
    default: () => h("textarea", { "data-words": "" }),
    panel: () => h("p", { "data-terminal": "" }, "Terminal"),
};

let browserElement: Element | null = null;

const request = vi.fn(() => {
    browserElement = document.documentElement;

    return Promise.resolve();
});

const exit = vi.fn(() => {
    browserElement = null;
    document.dispatchEvent(new Event("fullscreenchange"));

    return Promise.resolve();
});

function opened() {
    return mount(menuHosted(ChatPageLayout), { attachTo: document.body, props: { layout, panel }, slots });
}

type Page = ReturnType<typeof opened>;

const isFilled = () => useFullScreen().isFullScreen.value;
const button = (page: Page) => page.get("[data-chat-full-screen]");

function pressEscape(target: Element = document.body): void {
    target.dispatchEvent(new KeyboardEvent("keydown", { key: "Escape", bubbles: true, cancelable: true }));
}

async function enter(page: Page): Promise<void> {
    await button(page).trigger("click");
    await flushPromises();
}

describe("a chat in full screen", () => {
    let page: Page;

    beforeEach(() => {
        browserElement = null;
        Object.defineProperty(document, "fullscreenElement", { configurable: true, get: () => browserElement });
        document.documentElement.requestFullscreen = request;
        document.exitFullscreen = exit;
        window.history.replaceState({}, "", `/chats/${key}`);
        page = opened();
        visit.mockClear();
        reload.mockClear();
        request.mockClear();
        exit.mockClear();
    });

    afterEach(() => {
        useFullScreen().leaveFullScreen();
        page.unmount();
        document.body.innerHTML = "";
    });

    it("fills the window at its button and puts everything back at the next press", async () => {
        const tabs = page.get('[role="tablist"]');
        const plus = page.get("[data-chat-switcher-trigger]");
        const panelElement = page.get("[data-page-panel]").element;

        await enter(page);

        expect(isFilled()).toBe(true);
        expect(request).toHaveBeenCalledOnce();
        expect(button(page).attributes("aria-label")).toBe("Exit full screen");
        expect(tabs.isVisible()).toBe(false);
        expect(plus.isVisible()).toBe(false);
        expect(panelElement.classList).toContain("hidden!");
        expect(page.get("[data-terminal]").element.isConnected).toBe(true);

        await button(page).trigger("click");

        expect(isFilled()).toBe(false);
        expect(exit).toHaveBeenCalledOnce();
        expect(button(page).attributes("aria-label")).toBe("Full screen");
        expect(tabs.isVisible()).toBe(true);
        expect(plus.isVisible()).toBe(true);
        expect(panelElement.classList).not.toContain("hidden!");
        expect(visit).not.toHaveBeenCalled();
        expect(reload).not.toHaveBeenCalled();
    });

    it("keeps the words in the box and the place in the conversation through Escape", async () => {
        const field = page.get("[data-words]").element as HTMLTextAreaElement;
        const conversation = page.get("[data-chat-conversation]").element;
        field.value = "half a sentence";
        conversation.scrollTop = 120;

        await enter(page);
        pressEscape(field);
        await nextTick();

        expect(isFilled()).toBe(false);
        expect(page.get("[data-words]").element).toBe(field);
        expect(field.value).toBe("half a sentence");
        expect(conversation.scrollTop).toBe(120);
    });

    it("shows the chat's name in place of its tab", async () => {
        expect(page.find("[data-chat-full-screen-name]").exists()).toBe(false);

        await enter(page);

        expect(page.get("[data-chat-full-screen-name]").text()).toContain("Talk");
    });

    async function enterWithCard(): Promise<void> {
        const choice = { title: "Terminal offline", place: "in the project folder" };
        const notice = { text: "Offline", detail: null, command: "journal chat a", action: null };
        await page.setProps({ layout: { ...layout, notice: { ...notice, refusal: null, blocker: null, choice } } });
        await enter(page);
    }

    it("leaves Escape to the card of a closed terminal while the focus is in it", async () => {
        await enterWithCard();

        pressEscape(page.get("[data-chat-choice]").element);
        await flushPromises();

        expect(page.find("[data-chat-choice]").exists()).toBe(false);
        expect(isFilled()).toBe(true);
    });

    it("ends at Escape from the header, which cannot close the card of a closed terminal", async () => {
        await enterWithCard();

        pressEscape(button(page).element);

        expect(isFilled()).toBe(false);
        expect(page.find("[data-chat-choice]").exists()).toBe(true);
    });

    it.each(["dialog", "alertdialog", "menu"])("leaves Escape to a %s that lies over it", async (role) => {
        await enter(page);
        const overlay = document.body.appendChild(document.createElement("div"));
        overlay.setAttribute("role", role);

        pressEscape();
        expect(isFilled()).toBe(true);

        overlay.remove();
        pressEscape();
        expect(isFilled()).toBe(false);
    });

    it("leaves Escape to what opened after it", async () => {
        await enter(page);
        const later = Symbol("popover");
        openPopovers.add(later);

        pressEscape();
        expect(isFilled()).toBe(true);

        openPopovers.remove(later);
        pressEscape();
        expect(isFilled()).toBe(false);
    });

    it("ends once the browser leaves full screen by itself", async () => {
        await enter(page);

        browserElement = null;
        document.dispatchEvent(new Event("fullscreenchange"));

        expect(isFilled()).toBe(false);
        expect(exit).not.toHaveBeenCalled();
    });

    it("stays filled when the browser leaves full screen with a dialog open", async () => {
        await enter(page);
        document.body.appendChild(document.createElement("div")).setAttribute("role", "dialog");

        browserElement = null;
        document.dispatchEvent(new Event("fullscreenchange"));

        expect(isFilled()).toBe(true);
    });

    it.each([
        ["has no full screen", undefined],
        ["refuses it", () => Promise.reject(new TypeError("not allowed"))],
    ])("fills the window in a browser that %s", async (_, ask) => {
        document.documentElement.requestFullscreen = ask as unknown as () => Promise<void>;

        await enter(page);
        expect(isFilled()).toBe(true);

        pressEscape();
        expect(isFilled()).toBe(false);
        expect(exit).not.toHaveBeenCalled();
    });

    it("ends when the page goes to another address, and not when it stays", async () => {
        await enter(page);

        document.dispatchEvent(new Event("inertia:navigate"));
        expect(isFilled()).toBe(true);

        window.history.replaceState({}, "", "/tasks");
        document.dispatchEvent(new Event("inertia:navigate"));
        expect(isFilled()).toBe(false);
        expect(exit).toHaveBeenCalledOnce();
    });
});
