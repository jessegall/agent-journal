// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { h } from "vue";
import type { ChatLayoutData } from "@generated/types/chat";

const visit = vi.fn();
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    usePage: () => ({ props: {} }),
    router: { visit, post: vi.fn() },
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
        widthLabel: "Resize the panel",
        menu: null,
    },
    openPanel: null,
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    newChatLabel: "New chat",
    newChatHref: "/chats/new",
};

const slots = { default: () => h("p", "Conversation") };

describe("ChatPageLayout", () => {
    beforeEach(() => visit.mockClear());

    it("draws the chat alone, its tab band offering no panel", () => {
        const page = mount(menuHosted(ChatPageLayout), { props: { layout }, slots });

        expect(page.text()).toContain("Talk");
        expect(page.find("[data-page-panel]").exists()).toBe(false);
    });
});
