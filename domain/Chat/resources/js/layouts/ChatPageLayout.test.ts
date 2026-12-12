// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import { h } from "vue";
import ChatPageLayout from "./ChatPageLayout.vue";
import type { ChatLayoutData } from "@generated/types/chat";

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
        { property: "activity", label: "Activity", icon: "activity", emptyText: "No tools used yet", emptyLine: "Tools" },
        {
            property: "subagents",
            label: "Subagents",
            icon: "agents",
            emptyText: "No subagents started yet",
            emptyLine: "Subagents",
        },
    ],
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

describe("ChatPageLayout", () => {
    it("draws the chat's tabs and opens the inspector beside the conversation, its tabs switching the panel", async () => {
        const page = mount(ChatPageLayout, {
            props: { layout, "onUpdate:panel": (panel) => page.setProps({ panel }) },
            slots: { default: () => h("p", "Conversation"), panel: ({ panel }) => h("p", `Lines of ${panel.property}`) },
        });

        expect(page.text()).toContain("Talk");
        expect(page.find("[data-chat-split]").exists()).toBe(false);

        await page.get("[data-chat-inspector-button]").trigger("click");

        expect(page.get("[data-chat-split]").text()).toContain("Lines of activity");

        const subagentsTab = page
            .findAll("[data-chat-inspector-tabs] [role=tab]")
            .find((tab) => tab.text() === "Subagents");
        await subagentsTab?.trigger("click");

        expect(page.get("[data-chat-split]").text()).toContain("Lines of subagents");
    });
});
