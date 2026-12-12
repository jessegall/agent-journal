// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { beforeEach, describe, expect, it, vi } from "vitest";
import { h } from "vue";
import type { ChatLayoutData } from "@generated/types/chat";

const visit = vi.fn();
vi.mock("@inertiajs/vue3", async (importOriginal) => ({
    ...(await importOriginal<typeof import("@inertiajs/vue3")>()),
    router: { visit, post: vi.fn() },
}));

const { default: ChatPageLayout } = await import("./ChatPageLayout.vue");

const layout: ChatLayoutData = {
    title: "Talk",
    tabs: [
        {
            key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
            label: "Talk",
            href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA",
            closeUrl: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/close",
            count: null,
            mark: null,
            isWorking: false,
        },
    ],
    currentKey: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    firstUnreadKey: null,
    tabsLabel: "Open chats",
    listLabel: "All chats",
    listHref: "/chats",
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
    panels: [
        {
            key: "activity",
            label: "Activity",
            href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/activity",
            component: { owner: "Chat", path: "components/display/ChatActivityPanel" },
            emptyNotice: { icon: "activity", title: "No tools used yet", text: "Tools" },
        },
        {
            key: "subagents",
            label: "Subagents",
            href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA/subagents",
            component: { owner: "Chat", path: "components/display/ChatActivityPanel" },
            emptyNotice: { icon: "agents", title: "No subagents started yet", text: "Subagents" },
        },
    ],
    openPanelKey: null,
    closePanelHref: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA",
    closePanelLabel: "Close the panel",
    widthLabel: "Width of the chat",
    inspectorLabel: "Inspector",
    inputLabel: "Input",
    outputLabel: "Output",
    noOutputText: "No output yet.",
    markWhenLabel: "When",
    markSegmentsLabel: "Each part and how long it ran",
    reactions: ["👍"],
    newChatLabel: "New chat",
    newChatHref: "/chats/new",
};

const slots = { default: () => h("p", "Conversation"), panel: ({ panel }: { panel: { key: string } }) => h("p", `Lines of ${panel.key}`) };

describe("ChatPageLayout", () => {
    beforeEach(() => visit.mockClear());

    it("draws the chat alone, and its inspector button visits the first panel's address", async () => {
        const page = mount(ChatPageLayout, { props: { layout }, slots });

        expect(page.text()).toContain("Talk");
        expect(page.find("[data-chat-split]").exists()).toBe(false);

        await page.get("[data-chat-inspector-button]").trigger("click");

        expect(visit).toHaveBeenCalledWith(layout.panels[0]?.href, expect.objectContaining({ preserveScroll: true }));
    });

    it("draws the open panel beside the conversation, its tabs visiting the other panel and its close the chat", async () => {
        const page = mount(ChatPageLayout, { props: { layout: { ...layout, openPanelKey: "activity" } }, slots });

        expect(page.get("[data-chat-split]").text()).toContain("Lines of activity");

        const subagentsTab = page
            .findAll("[data-chat-inspector-tabs] [role=tab]")
            .find((tab) => tab.text() === "Subagents");
        await subagentsTab?.trigger("click");

        expect(visit).toHaveBeenCalledWith(layout.panels[1]?.href, expect.objectContaining({ preserveState: true }));

        await page.get("[data-chat-inspector-button]").trigger("click");

        expect(visit).toHaveBeenLastCalledWith(layout.closePanelHref, expect.objectContaining({ preserveScroll: true }));
    });
});
