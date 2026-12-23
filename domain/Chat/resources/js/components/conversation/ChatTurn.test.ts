// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ChatEntryData } from "@generated/types/chat";
import ChatTurn from "./ChatTurn.vue";

const conversation = {
    key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    title: "Talk",
    reactions: [],
    messageControls: [],
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
};

function ownMessage(state: ChatEntryData["delivery"]["state"], label: string): ChatEntryData {
    return {
        id: "m1",
        type: "message",
        isByViewer: true,
        isBoundary: false,
        isInline: false,
        groupLine: null,
        href: null,
        card: null,
        text: "Run the tests",
        delivery: { state, label, isRead: false },
    } as ChatEntryData;
}

/** The turn of the entry, drawn with its parts stubbed. */
function draw(entry: ChatEntryData) {
    return shallowMount(ChatTurn, {
        props: {
            turn: { entry, marks: [entry], showsName: false, showsReplyTo: true, isNewest: false },
            conversation: conversation as never,
            agentMessageStates: [],
            subagentStates: [],
            openMark: null,
        },
        global: { stubs: { SwitchCase: false, ChatBoundary: false, IconText: false } },
    });
}

describe("ChatTurn", () => {
    it("says under your own message what it waits for, only while it waits", () => {
        const waiting = draw(ownMessage("waiting", "Waiting"));
        const delivered = draw(ownMessage("delivered", "Delivered"));

        expect(waiting.get("[data-chat-waiting]").text()).toContain("Waiting");
        expect(delivered.find("[data-chat-waiting]").exists()).toBe(false);
    });

    it("draws a compaction as a line across the chat, with its menu", () => {
        const compacted = {
            id: "x1",
            type: "mark",
            isBoundary: true,
            card: null,
            text: "Compacted",
            contextMenu: { mark: "chat.mark/x1" },
        } as ChatEntryData;
        const turn = draw(compacted);
        const line = turn.get("[data-chat-boundary]");

        expect(line.text()).toBe("Compacted");
        expect(line.attributes("data-context-menu")).toBe("chat.mark/x1");
        expect(line.attributes("data-chat-boundary")).toBeDefined();
    });
});
