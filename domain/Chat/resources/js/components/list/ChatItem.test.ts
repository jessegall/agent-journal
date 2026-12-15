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
    contextMenu: null,
    actions: [],
    count: 3,
};

describe("ChatItem", () => {
    it("ends with the unread count, without a chevron", () => {
        const view = mount(ChatItem, { props: { item } });

        expect(view.get("[data-chat-item-count]").text()).toBe("3");
        expect(view.find("[data-chat-item-chevron]").exists()).toBe(false);
    });

    it("shows no count when every message is read", () => {
        const view = mount(ChatItem, { props: { item: { ...item, count: null } } });

        expect(view.find("[data-chat-item-count]").exists()).toBe(false);
    });
});
