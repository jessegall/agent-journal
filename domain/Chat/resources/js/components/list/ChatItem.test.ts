// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatItem from "./ChatItem.vue";
import type { ChatListItemData } from "@generated/types/chat";

const item: ChatListItemData = {
    key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    label: "Talk",
    line: null,
    href: "/chats/01JAAAAAAAAAAAAAAAAAAAAAAA",
    icon: "speech",
    mark: null,
    markLabel: null,
    hasActions: false,
    actions: [],
    count: 3,
};

describe("ChatItem", () => {
    it("ends with the unread count and then a chevron", () => {
        const view = mount(ChatItem, { props: { item } });
        const count = view.get("[data-chat-item-count]");
        const chevron = view.get("[data-chat-item-chevron]");

        expect(count.text()).toBe("3");
        expect(count.element.compareDocumentPosition(chevron.element) & Node.DOCUMENT_POSITION_FOLLOWING).toBeTruthy();
    });

    it("shows only the chevron when every message is read", () => {
        const view = mount(ChatItem, { props: { item: { ...item, count: null } } });

        expect(view.find("[data-chat-item-count]").exists()).toBe(false);
        expect(view.find("[data-chat-item-chevron]").exists()).toBe(true);
    });
});
