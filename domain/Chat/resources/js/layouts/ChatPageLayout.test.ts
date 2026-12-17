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
    listLabel: "All chats",
    listHref: "/chats",
    panel: {
        key: "chat",
        label: "Beside the chat",
        tabs: [],
        closeLabel: "Close the panel",
        openLabel: "Open panel",
        widthLabel: "Resize the panel",
        menu: null,
    },
    openPanel: null,
    agentMenu: null,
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

    it("draws the chat alone, its tab band offering no panel", () => {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout }, slots });

        expect(page.text()).toContain("Talk");
        expect(page.find("[data-page-panel]").exists()).toBe(false);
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

    it("shows the offline notice across the page only while the chat has one", () => {
        const offline = mount(menuHosted(ChatPageLayout), {
            props: { layout: { ...layout, offlineNotice: "Offline" } },
            slots,
        });
        const online = mount(menuHosted(ChatPageLayout), { props: { layout }, slots });

        expect(offline.find("[data-notice-bar]").text()).toBe("Offline");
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
