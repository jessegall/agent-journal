// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it } from "vitest";
import type { OpenChatData } from "@generated/types/chat";
import OpenChatTab from "./OpenChatTab.vue";

const chat: OpenChatData = {
    key: "a",
    label: "Webshop stock",
    count: 0,
    newWords: null,
    contextMenu: null,
    agent: { name: "Wren", mark: { label: "Claude", mark: "claude" }, status: "working", line: "" } as never,
};

it("shows a dot while the agent works, and how a new message starts in its place", async () => {
    const tab = mount(OpenChatTab, { props: { chat } });

    expect(tab.find("[data-working]").exists()).toBe(true);
    expect(tab.find("[data-new-words]").exists()).toBe(false);

    await tab.setProps({ chat: { ...chat, count: 2, newWords: "All tests pass." } });

    expect(tab.find("[data-working]").exists()).toBe(false);
    expect(tab.get("[data-new-words]").text()).toBe("All tests pass.");
    expect(tab.get("[data-unread-badge]").text()).toBe("2");
});

it("opens with a press and closes with its cross alone", async () => {
    const tab = mount(OpenChatTab, { props: { chat } });

    await tab.get("[data-close-chat]").trigger("click");
    expect(tab.emitted()).toMatchObject({ close: [[]] });
    expect(tab.emitted("open")).toBeUndefined();

    await tab.get("button").trigger("click");
    expect(tab.emitted("open")).toHaveLength(1);
});
