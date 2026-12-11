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
            count: null,
            mark: null,
            isWorking: false,
        },
    ],
    currentKey: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    tabsLabel: "Open chats",
    listLabel: "All chats",
    listHref: "/chats",
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
    panels: [{ prop: "activity", label: "Activity", icon: "activity", emptyText: "No tools used yet" }],
    closePanelLabel: "Close the panel",
    widthLabel: "Width of the chat",
    newChatLabel: "New chat",
    newChatForm: {
        dialog: "chats.create",
        title: "New chat",
        fields: [],
        submit: "Start chat",
        cancel: "Cancel",
        url: "/chats",
    },
};

describe("ChatPageLayout", () => {
    it("draws the chat's tabs and opens a panel beside the conversation from its button", async () => {
        const page = mount(ChatPageLayout, {
            props: { layout, "onUpdate:panel": (panel) => page.setProps({ panel }) },
            slots: { default: () => h("p", "Conversation"), panel: ({ panel }) => h("p", `Lines of ${panel.prop}`) },
        });

        expect(page.text()).toContain("Talk");
        expect(page.find("[data-chat-split]").exists()).toBe(false);

        await page.get("[data-chat-panel-button='activity']").trigger("click");

        expect(page.get("[data-chat-split]").text()).toContain("Lines of activity");
    });
});
