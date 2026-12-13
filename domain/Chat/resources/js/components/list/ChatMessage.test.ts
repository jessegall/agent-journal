// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatMessage from "./ChatMessage.vue";
import type { ChatEntryData } from "@generated/types/chat";

const agentMessage: ChatEntryData = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    type: "message",
    contextMenu: "chat.message/m1",
    actorId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
    author: { name: "Ada", initials: "A", mark: { label: "Claude", markUrl: "/claude.svg", hasBrandColours: true } },
    isByViewer: false,
    text: "**Done**",
    html: "<p><strong>Done</strong></p>",
    at: "2026-12-11T05:00:00+00:00",
    icon: null,
    details: [],
    replyTo: null,
    isRead: false,
    attachments: [],
    card: null,
    position: "2026-12-11T10:00:00.000000Z,01JAAAAAAAAAAAAAAAAAAAAAAA",
    reactions: [],
    segments: [],
};

describe("ChatMessage", () => {
    it("draws another's message under its author's head from its Markdown, and your own as typed without a head", () => {
        const theirs = mount(ChatMessage, { props: { message: agentMessage, continuesRun: false } });
        const yours = mount(ChatMessage, {
            props: { message: { ...agentMessage, isByViewer: true }, continuesRun: false },
        });

        expect(theirs.text()).toContain("Ada");
        expect(theirs.find("strong").text()).toBe("Done");
        expect(theirs.classes()).toContain("bg-bubble-agent");
        expect(yours.text()).not.toContain("Ada");
        expect(yours.text()).toContain("**Done**");
        expect(yours.classes()).toContain("bg-bubble");
    });

    it("drops the head of a message that follows one of the same author's", () => {
        const follows = mount(ChatMessage, { props: { message: agentMessage, continuesRun: true } });

        expect(follows.text()).not.toContain("Ada");
    });

    it("shows the message it answers above its text, and asks to reply or quote from its actions", async () => {
        const reply = {
            ...agentMessage,
            replyTo: { id: "01JCCCCCCCCCCCCCCCCCCCCCCC", authorName: "Grace", text: "Run the tests" },
        };
        const message = mount(ChatMessage, { props: { message: reply, continuesRun: false } });

        expect(message.get("[data-chat-reply-to]").text()).toContain("Grace");
        expect(message.get("[data-chat-reply-to]").text()).toContain("Run the tests");

        await message.get("[data-chat-reply]").trigger("click");
        await message.get("[data-chat-quote]").trigger("click");

        expect(message.emitted("reply")).toHaveLength(1);
        expect(message.emitted("quote")).toHaveLength(1);
    });

    it("marks your own message delivered, and read once the others read it", () => {
        const delivered = mount(ChatMessage, {
            props: { message: { ...agentMessage, isByViewer: true }, continuesRun: false },
        });
        const read = mount(ChatMessage, {
            props: { message: { ...agentMessage, isByViewer: true, isRead: true }, continuesRun: false },
        });

        expect(delivered.get("[data-chat-delivery]").attributes("data-chat-delivery")).toBe("delivered");
        expect(read.get("[data-chat-delivery]").attributes("data-chat-delivery")).toBe("read");
    });

    it("lists the files given with it, each a download", () => {
        const attachment = {
            id: "01JDDDDDDDDDDDDDDDDDDDDDDD",
            name: "notes.txt",
            size: "12 B",
            href: "/chats/c1/uploads/u1",
        };
        const message = mount(ChatMessage, {
            props: { message: { ...agentMessage, attachments: [attachment] }, continuesRun: false },
        });
        const link = message.get("[data-chat-attachment]");

        expect(link.text()).toContain("notes.txt");
        expect(link.attributes("href")).toBe("/chats/c1/uploads/u1");
        expect(link.attributes("download")).toBeDefined();
    });

    it("shows its reactions and asks to react from its picker", async () => {
        const reacted = { ...agentMessage, reactions: [{ reaction: "👍", count: 2, isViewers: true }] };
        const message = mount(ChatMessage, {
            props: { message: reacted, continuesRun: false, reactionChoices: ["👍", "🎉"] },
        });

        expect(message.get("[data-chat-reaction='👍']").text()).toContain("2");
        await message.get("[data-chat-react]").trigger("click");
        await message.get("[data-chat-reaction-choice='🎉']").trigger("click");

        expect(message.emitted("react")).toEqual([["🎉"]]);
    });
});
