// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { expect, it, vi } from "vitest";
import { agentStateWords } from "@components/display/agentState";
import type { ChatTabData, ChatTabStatus } from "@generated/types/chat";

vi.mock("@inertiajs/vue3", () => ({
    router: { on: () => () => undefined },
    usePage: () => ({ props: {} }),
}));

const { default: ChatChooserItem } = await import("./ChatChooserItem.vue");
const { default: ChatTabLabel } = await import("../layout/ChatTabLabel.vue");

/** A chat that stands so, whatever its agent does. */
function chatThatIs(displayStatus: ChatTabStatus): ChatTabData {
    return {
        key: "a",
        label: "Garden",
        href: "/chats/a",
        closeUrl: "/chats/a/close",
        moveUrl: null,
        count: 0,
        isWaiting: displayStatus === "waiting",
        displayStatus,
        isPinned: false,
        openedRank: 0,
        lastWrittenAt: null,
        agent: {
            name: "Ada",
            mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true },
            status: "working",
        } as ChatTabData["agent"],
        contextMenu: null,
        position: null,
    };
}

it.each<ChatTabStatus>(["waiting", "working", "idle", "offline"])(
    "shows a chat that is %s as its tab does",
    (status) => {
        const chat = chatThatIs(status);
        const item = mount(ChatChooserItem, { props: { id: "option", chat, words: "" } });
        const tab = mount(ChatTabLabel, { props: { tab: chat, isOpen: false } });

        expect(item.get("[data-chat-state]").text()).toBe(agentStateWords[status]);
        expect(tab.findComponent({ name: "DriverMark" }).props("state")).toBe(status);
    },
);
