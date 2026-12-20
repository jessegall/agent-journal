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
    iconStatus: null,
    iconStatusLabel: null,
    isUnread: false,
    lineType: null,
    contextMenu: null,
    actions: [],
    count: 3,
    agent: null,
};

describe("ChatItem", () => {
    it("ends with the unread count, without a chevron", () => {
        const view = mount(ChatItem, { props: { item } });

        expect(view.get("[data-unread-badge]").text()).toBe("3");
        expect(view.find("[data-chat-item-chevron]").exists()).toBe(false);
    });

    it("shows no count when every message is read", () => {
        const view = mount(ChatItem, { props: { item: { ...item, count: 0 } } });

        expect(view.find("[data-unread-badge]").exists()).toBe(false);
    });
});
