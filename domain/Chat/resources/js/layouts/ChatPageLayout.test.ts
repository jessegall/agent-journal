// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { h } from "vue";
import type { ChatLayoutData } from "@generated/types/chat";

const visit = vi.fn();
const post = vi.fn((_url: string, _data: unknown, options: { onSuccess?: () => void }) => options.onSuccess?.());
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: {} }),
    router: { visit },
    useForm: (data: unknown) => ({
        post: (url: string, options: { onSuccess?: () => void }) => post(url, data, options),
    }),
}));

const { menuHosted } = await import("@shared/testing/pageActionHost");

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
            count: null,
            mark: null,
            isWorking: false,
            isOnline: false,
            isLocal: false,
        },
    ],
    currentKey: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    tabsLabel: "Open chats",
    listHref: "/chats",
    panel: {
        key: "chat",
        label: "Beside the chat",
        tabs: [],
        closeLabel: "Close the panel",
        widthLabel: "Resize the panel",
        menu: null,
    },
    toolbar: {
        label: "This chat",
        panels: [
            {
                key: "activity",
                label: "Activity",
                icon: "activity",
                href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/activity",
            },
            { key: "terminal", label: "Terminal", icon: "term", href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/terminal" },
        ],
        location: { label: "Shop", href: "/projects/01JBBBBBBBBBBBBBBBBBBBBBBB" },
        contextMenu: null,
        menuSubject: "this chat",
    },
    openPanel: null,
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    newChatLabel: "New chat",
    newChatHref: "/chats/new",
    offlineNotice: null,
};

const slots = { default: () => h("p", "Conversation") };

describe("ChatPageLayout", () => {
    beforeEach(() => {
        visit.mockClear();
        post.mockClear();
    });

    it("draws the chat alone, its tab band offering no panel and only New chat at its end", () => {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout }, slots });

        expect(page.text()).toContain("Talk");
        expect(page.find("[data-page-panel]").exists()).toBe(false);
        expect(page.find("[data-new-chat]").exists()).toBe(true);
        expect(page.find("[data-all-chats]").exists()).toBe(false);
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

    async function closeOpenTab(data: ChatLayoutData, key: string): Promise<void> {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout: data }, slots });

        await page.find(`[data-tab-key="${key}"] button`).trigger("click");
    }

    it("offers each panel from the toolbar, pressed and closing it while it is open, and the agent's project", () => {
        const closed = mount(menuHosted(ChatPageLayout), { props: { layout }, slots });
        const openLayout = {
            ...layout,
            panel: { ...layout.panel, openKey: "terminal", closeHref: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA" },
        };
        const open = mount(menuHosted(ChatPageLayout), { props: { layout: openLayout }, slots });
        const terminal = open.get('[data-chat-toolbar-panel="terminal"]');

        expect(closed.get('[data-chat-toolbar-panel="terminal"]').attributes("href")).toBe(
            "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/terminal",
        );
        expect(terminal.attributes("aria-pressed")).toBe("true");
        expect(terminal.attributes("aria-label")).toBe("Terminal");
        expect(terminal.text()).toBe("");
        expect(terminal.attributes("href")).toBe("/chats/01JAAAAAAAAAAAAAAAAAAAAAAA");
        expect(open.get("[data-chat-toolbar-place]").text()).toBe("Shop");
    });

    it("shows the offline notice across the page only while the chat has one", () => {
        const offline = mount(menuHosted(ChatPageLayout), {
            props: { layout: { ...layout, offlineNotice: "Offline" } },
            slots,
        });
        const online = mount(menuHosted(ChatPageLayout), { props: { layout }, slots });

        expect(offline.find("[data-notice-bar]").text()).toBe("Offline");
        expect(offline.html().indexOf("data-chat-toolbar")).toBeLessThan(offline.html().indexOf("data-notice-bar"));
        expect(online.find("[data-notice-bar]").exists()).toBe(false);
    });

    it("opens the chat to the left when the open tab closes", async () => {
        await closeOpenTab(tabsOf(["a", "b", "c"], "b"), "b");

        expect(post).toHaveBeenCalledWith("/chats/b/close", {}, expect.anything());
        expect(visit).toHaveBeenCalledWith("/chats/a");
    });

    it("opens the chat to the right when the first tab closes", async () => {
        await closeOpenTab(tabsOf(["a", "b"], "a"), "a");

        expect(visit).toHaveBeenCalledWith("/chats/b");
    });

    it("opens the chats page when the last tab closes", async () => {
        await closeOpenTab(tabsOf(["a"], "a"), "a");

        expect(visit).toHaveBeenCalledWith("/chats");
    });

    it("stays on the chat when another tab closes", async () => {
        await closeOpenTab(tabsOf(["a", "b"], "a"), "b");

        expect(post).toHaveBeenCalledWith("/chats/b/close", {}, expect.anything());
        expect(visit).not.toHaveBeenCalled();
    });
});
