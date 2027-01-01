// @vitest-environment happy-dom
import { shallowMount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import type { ChatMessageEntryData, MessageDeliveryData } from "@generated/types/chat";
import type { ChatEntry } from "../../chatEntries";
import ChatTurn from "./ChatTurn.vue";
import RecordCard from "../display/RecordCard.vue";

const conversation = {
    key: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    title: "Talk",
    reactions: [],
    messageControls: [],
    changeMessageHref: "/actions/UpdateMessageCommand/chat",
    emptyText: "No messages yet",
    composerPlaceholder: "Write a message",
    sendLabel: "Send",
};

function ownMessage(state: MessageDeliveryData["state"], label: string): ChatMessageEntryData {
    return {
        id: "m1",
        type: "message",
        isByViewer: true,
        text: "Run the tests",
        delivery: { state, label, isRead: false },
    } as ChatMessageEntryData;
}

/** The turn of the entry, drawn with its parts stubbed. */
function draw(entry: ChatEntry) {
    return shallowMount(ChatTurn, {
        props: {
            turn: { entry, marks: [entry], showsName: false, isNewest: false },
            conversation: conversation as never,
            childStates: [],
            openMark: null,
        },
        global: {
            stubs: { TypeCase: false, ChatBoundary: false, Spinner: false, WaitingLine: false, IconText: false },
        },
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
            isRunning: false,
            icon: "tick",
            text: "Compacted",
            contextMenu: { mark: "chat.mark/x1" },
        } as ChatEntry;
        const turn = draw(compacted);
        const line = turn.get("[data-chat-boundary]");

        expect(line.text()).toBe("Compacted");
        expect(line.attributes("data-context-menu")).toBe("chat.mark/x1");
        expect(line.attributes("data-chat-boundary")).toBeDefined();
    });

    it("shows a turning ring on the line of a compaction only while it goes on", () => {
        const line = {
            id: "x1",
            type: "mark" as const,
            isBoundary: true,
            icon: "minimize" as const,
            text: "Compacting…",
        };
        const running = draw({ ...line, isRunning: true } as ChatEntry);
        const left = draw({ ...line, isRunning: false } as ChatEntry);

        expect(running.find(".spinner").exists()).toBe(true);
        expect(left.find(".spinner").exists()).toBe(false);
        expect(left.get("[data-chat-boundary]").text()).toBe("Compacting…");
    });

    it("names the place of a card that is no bar, so it docks once it is off the screen", () => {
        const turn = draw({ id: "entry-1", type: "card", quote: "", card: { title: "Design" } } as ChatEntry);

        expect(turn.findComponent(RecordCard).attributes("data-card-place")).toBe("entry-1");
    });
});
