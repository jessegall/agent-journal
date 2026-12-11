// @vitest-environment happy-dom
import { mount } from "@vue/test-utils";
import { describe, expect, it } from "vitest";
import ChatMessage from "./ChatMessage.vue";
import type { ChatEntryData } from "@generated/types/chat";

const agentMessage: ChatEntryData = {
    id: "01JAAAAAAAAAAAAAAAAAAAAAAA",
    type: "message",
    actorId: "01JBBBBBBBBBBBBBBBBBBBBBBB",
    author: { name: "Ada", initials: "A", mark: { label: "Claude", markUrl: "/claude.svg", hasOwnColours: true } },
    isOwn: false,
    text: "**Done**",
    html: "<p><strong>Done</strong></p>",
    at: "2026-12-11T05:00:00+00:00",
    icon: null,
    details: [],
};

describe("ChatMessage", () => {
    it("draws another's message under its author's head from its Markdown, and your own as typed without a head", () => {
        const theirs = mount(ChatMessage, { props: { message: agentMessage, continuesRun: false } });
        const yours = mount(ChatMessage, { props: { message: { ...agentMessage, isOwn: true }, continuesRun: false } });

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
});
